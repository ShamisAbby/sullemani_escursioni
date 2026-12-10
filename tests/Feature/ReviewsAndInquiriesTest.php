<?php

namespace Tests\Feature;

use App\Mail\InquiryReceivedMail;
use App\Mail\NewInquiryAdminMail;
use App\Models\Inquiry;
use App\Models\Review;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ReviewsAndInquiriesTest extends TestCase
{
    use RefreshDatabase;

    protected function reviewPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Giulia',
            'email' => 'giulia@example.it',
            'country' => 'Milano',
            'rating' => 5,
            'title' => 'Giornata splendida',
            'body' => 'Esperienza bellissima, organizzazione perfetta e guida molto preparata.',
            'privacy' => '1',
        ], $this->spamFields(), $overrides);
    }

    public function test_reviews_are_moderated_before_publication(): void
    {
        $tour = $this->tour();

        $this->post(route('tours.reviews.store', $tour), $this->reviewPayload())->assertSessionHas('review_sent');
        $review = Review::firstOrFail();
        $this->assertSame('pending', $review->status->value);

        $this->get(route('tours.show', $tour))->assertDontSee('Giornata splendida');

        $this->actingAs($this->admin(['reviews']))->patch(route('admin.reviews.moderate', $review), ['status' => 'approved']);

        $this->get(route('tours.show', $tour))->assertSee('Giornata splendida')->assertSee('AggregateRating', false);
        $this->get(route('reviews.index'))->assertSee('Giornata splendida');
    }

    public function test_review_validation_uses_its_own_error_bag(): void
    {
        $tour = $this->tour();
        $this->post(route('tours.reviews.store', $tour), $this->reviewPayload(['rating' => 9, 'body' => 'corto']))
            ->assertSessionHasErrorsIn('review', ['rating', 'body']);
        $this->assertSame(0, Review::count());
    }

    public function test_imported_reviews_require_a_verifiable_source(): void
    {
        $admin = $this->admin(['reviews']);
        $this->actingAs($admin)->post(route('admin.reviews.store'), [
            'name' => 'Luca', 'rating' => 5, 'title' => 'Ottimo', 'body' => 'Testo della recensione', 'source' => 'imported',
        ])->assertSessionHasErrors('source_note');
    }

    public function test_contact_and_quote_inquiries_are_stored_and_notified(): void
    {
        Mail::fake();
        Settings::set(['booking_notification_emails' => 'staff@example.com']);
        $tour = $this->tour();

        $this->post(route('inquiries.store'), array_merge([
            'name' => 'Anna Bianchi', 'email' => 'anna@example.it', 'message' => 'Vorrei informazioni sulle escursioni.', 'privacy' => '1',
        ], $this->spamFields()))->assertRedirect(route('inquiries.thanks'));

        $this->post(route('quote.store'), array_merge([
            'name' => 'Paolo Verdi', 'email' => 'paolo@example.it', 'tour_id' => $tour->id, 'travelers' => 4,
            'preferred_dates' => 'Febbraio', 'message' => 'Siamo in quattro, che prezzo fate?', 'privacy' => '1',
        ], $this->spamFields()))->assertRedirect(route('inquiries.thanks'));

        $this->assertSame(2, Inquiry::count());
        $this->assertSame('quote', Inquiry::where('email', 'paolo@example.it')->value('type'));
        $this->assertSame($tour->title, Inquiry::where('email', 'paolo@example.it')->value('tour_title'));
        Mail::assertSent(NewInquiryAdminMail::class, 2);
        Mail::assertSent(InquiryReceivedMail::class, 2);

        $this->followingRedirects()->post(route('inquiries.store'), array_merge([
            'name' => 'Anna', 'email' => 'anna2@example.it', 'message' => 'Altro messaggio di prova.', 'privacy' => '1',
        ], $this->spamFields()))->assertSee('Grazie per averci contattato!');
    }

    public function test_inquiry_requires_privacy_consent(): void
    {
        $this->post(route('inquiries.store'), array_merge([
            'name' => 'Anna', 'email' => 'anna@example.it', 'message' => 'Vorrei informazioni.',
        ], $this->spamFields()))->assertSessionHasErrors('privacy');
    }

    public function test_admin_manages_inquiry_status(): void
    {
        $inquiry = new Inquiry(['name' => 'A', 'email' => 'a@example.it', 'message' => 'Messaggio di prova']);
        $inquiry->privacy_accepted_at = now();
        $inquiry->status = \App\Enums\InquiryStatus::New;
        $inquiry->save();

        $admin = $this->admin(['inquiries']);
        $this->actingAs($admin)->get(route('admin.inquiries.show', $inquiry))->assertOk();
        $this->assertSame('opened', $inquiry->fresh()->status->value);
        $this->assertNotNull($inquiry->fresh()->opened_at);

        $this->actingAs($admin)->put(route('admin.inquiries.update', $inquiry), ['status' => 'closed', 'internal_notes' => 'Risposto via WhatsApp']);
        $this->assertSame('closed', $inquiry->fresh()->status->value);
    }

    public function test_public_forms_are_rate_limited(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post(route('inquiries.store'), []);
        }
        $this->post(route('inquiries.store'), [])->assertStatus(429);
    }
}
