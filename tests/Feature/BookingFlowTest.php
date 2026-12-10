<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PriceBasis;
use App\Mail\BookingConfirmedMail;
use App\Mail\BookingReceivedMail;
use App\Mail\NewBookingAdminMail;
use App\Models\Booking;
use App\Models\EmailLog;
use App\Models\TourOption;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
        Settings::set(['booking_notification_emails' => 'staff@example.com']);
    }

    public function test_booking_request_is_stored_as_pending_with_server_side_price(): void
    {
        $tour = $this->tour(['price' => 80, 'price_basis' => PriceBasis::PerPerson, 'child_price' => 40]);

        $response = $this->post(route('bookings.store', $tour), $this->bookingPayload([
            'adults' => 2, 'children' => 1,
            // Manipulated values sent by a malicious browser must be ignored
            'unit_price' => 1, 'estimated_total' => 1, 'status' => 'confirmed', 'final_price' => 1,
        ]));

        $response->assertRedirect(route('bookings.thanks'));
        $booking = Booking::firstOrFail();

        $this->assertSame(BookingStatus::Pending, $booking->status);
        $this->assertSame('200.00', (string) $booking->estimated_total);
        $this->assertSame('80.00', (string) $booking->unit_price);
        $this->assertNull($booking->final_price);
        $this->assertMatchesRegularExpression('/^SEZ-\d{2}-[A-Z0-9]{6}$/', $booking->reference);
        $this->assertSame($tour->title, $booking->tour_title);

        Mail::assertSent(BookingReceivedMail::class, fn ($m) => $m->hasTo('mario.rossi@example.it'));
        Mail::assertSent(NewBookingAdminMail::class, fn ($m) => $m->hasTo('staff@example.com'));
        Mail::assertNotSent(BookingConfirmedMail::class);
        $this->assertSame(2, EmailLog::where('status', 'sent')->count());

        $this->followRedirects($response)->assertSee('Grazie per la tua richiesta!')->assertSee($booking->reference);
    }

    public function test_booking_wizard_reopens_on_the_step_with_the_problem(): void
    {
        $tour = $this->tour(['status' => 'published', 'price' => 50]);
        $page = route('tours.show', $tour);

        $this->from($page)->post(route('bookings.store', $tour), $this->bookingPayload(['email' => 'not-an-email']))->assertRedirect($page);
        $this->get($page)->assertOk()->assertSee('\\u0022initialStep\\u0022:2', false);

        $this->from($page)->post(route('bookings.store', $tour), $this->bookingPayload(['privacy' => null]))->assertRedirect($page);
        $this->get($page)->assertSee('\\u0022initialStep\\u0022:3', false);

        $this->get($page)->assertSee('\\u0022initialStep\\u0022:1', false)->assertSee('Passaggi della prenotazione');
    }

    public function test_tour_without_price_is_stored_without_inventing_a_total(): void
    {
        $tour = $this->tour(['price' => null]);

        $this->post(route('bookings.store', $tour), $this->bookingPayload())->assertRedirect(route('bookings.thanks'));

        $booking = Booking::firstOrFail();
        $this->assertNull($booking->unit_price);
        $this->assertNull($booking->estimated_total);
    }

    public function test_children_without_a_child_price_leave_total_undefined(): void
    {
        $tour = $this->tour(['price' => 50, 'price_basis' => PriceBasis::PerPerson]);
        $this->post(route('bookings.store', $tour), $this->bookingPayload(['children' => 2]));

        $this->assertNull(Booking::first()->estimated_total);
    }

    public function test_option_price_overrides_and_option_must_belong_to_the_tour(): void
    {
        $tour = $this->tour(['price' => 50, 'price_basis' => PriceBasis::PerPerson]);
        $option = TourOption::create(['tour_id' => $tour->id, 'name' => 'Privato', 'price' => 300, 'price_basis' => PriceBasis::PerGroup, 'is_active' => true]);
        $otherOption = TourOption::create(['tour_id' => $this->tour()->id, 'name' => 'Altro', 'is_active' => true]);

        $this->post(route('bookings.store', $tour), $this->bookingPayload(['tour_option_id' => $otherOption->id]))
            ->assertSessionHasErrors('tour_option_id');

        $this->post(route('bookings.store', $tour), $this->bookingPayload(['tour_option_id' => $option->id, 'adults' => 4]))
            ->assertRedirect(route('bookings.thanks'));

        $booking = Booking::firstOrFail();
        $this->assertSame('Privato', $booking->option_name);
        $this->assertSame('300.00', (string) $booking->estimated_total);
    }

    public function test_option_is_required_when_tour_has_options(): void
    {
        $tour = $this->tour();
        TourOption::create(['tour_id' => $tour->id, 'name' => 'Con pranzo', 'is_active' => true]);

        $this->post(route('bookings.store', $tour), $this->bookingPayload())->assertSessionHasErrors('tour_option_id');
    }

    public function test_validation_rejects_invalid_data(): void
    {
        $tour = $this->tour(['max_participants' => 4]);

        $this->post(route('bookings.store', $tour), $this->bookingPayload([
            'travel_date' => now()->subDay()->toDateString(),
            'email' => 'non-una-email',
            'phone' => 'abc',
            'privacy' => null,
        ]))->assertSessionHasErrors(['travel_date', 'email', 'phone', 'privacy']);

        $this->post(route('bookings.store', $tour), $this->bookingPayload(['adults' => 5]))->assertSessionHasErrors('adults');

        $this->assertSame(0, Booking::count());
    }

    public function test_duplicate_submissions_do_not_create_two_bookings(): void
    {
        $tour = $this->tour();
        $payload = $this->bookingPayload();

        $this->post(route('bookings.store', $tour), $payload);
        $this->post(route('bookings.store', $tour), $payload);

        $this->assertSame(1, Booking::count());
    }

    public function test_spam_protection(): void
    {
        $tour = $this->tour();

        // Honeypot filled: silently discarded
        $this->post(route('bookings.store', $tour), $this->bookingPayload(['sito_web' => 'http://spam.example']))
            ->assertRedirect(route('bookings.thanks'));
        $this->assertSame(0, Booking::count());

        // Submitted too fast
        $this->post(route('bookings.store', $tour), $this->bookingPayload(['_ft' => \Illuminate\Support\Facades\Crypt::encryptString((string) now()->timestamp)]))
            ->assertSessionHasErrors('form');
        $this->assertSame(0, Booking::count());
    }

    public function test_unpublished_tours_cannot_be_booked(): void
    {
        $tour = $this->tour(['status' => \App\Enums\ContentStatus::Unpublished]);
        $this->post(route('bookings.store', $tour), $this->bookingPayload())->assertNotFound();
    }

    public function test_status_page_requires_a_valid_signature(): void
    {
        $tour = $this->tour();
        $this->post(route('bookings.store', $tour), $this->bookingPayload());
        $booking = Booking::firstOrFail();

        $this->get('/prenotazione/'.$booking->reference)->assertForbidden();
        $this->get($booking->statusUrl())->assertOk()->assertSee($booking->reference)->assertSee('in attesa');
    }

    public function test_admin_confirmation_generates_pdf_and_emails_it_once(): void
    {
        $tour = $this->tour();
        $this->post(route('bookings.store', $tour), $this->bookingPayload());
        $booking = Booking::firstOrFail();
        $admin = $this->admin(['bookings']);

        $confirm = [
            'confirmed_date' => now()->addDays(10)->toDateString(),
            'adults' => 2, 'children' => 0,
            'final_price' => '150', 'final_currency' => 'USD',
            'confirmed_pickup' => 'Reception hotel ore 8:00',
            'confirmation_message' => 'Portate crema solare.',
            'confirm' => '1',
        ];

        // Explicit confirmation checkbox is required
        $this->actingAs($admin)->post(route('admin.bookings.confirm', $booking), [...$confirm, 'confirm' => null])
            ->assertSessionHasErrors('confirm');
        Mail::assertNotSent(BookingConfirmedMail::class);

        $this->actingAs($admin)->post(route('admin.bookings.confirm', $booking), $confirm)->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertSame($admin->id, $booking->confirmed_by);
        $this->assertSame('150.00', (string) $booking->final_price);
        $this->assertNotNull($booking->confirmation_sent_at);
        Storage::disk('local')->assertExists($booking->confirmation_pdf_path);
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($booking->confirmation_pdf_path));

        Mail::assertSent(BookingConfirmedMail::class, function (BookingConfirmedMail $mail) use ($booking) {
            $attachments = $mail->attachments();

            return $mail->hasTo($booking->email) && count($attachments) === 1;
        });

        // Repeating the action does not send a second confirmation
        $this->actingAs($admin)->post(route('admin.bookings.confirm', $booking), $confirm)->assertSessionHas('error');
        Mail::assertSent(BookingConfirmedMail::class, 1);

        $this->assertDatabaseHas('booking_status_histories', ['booking_id' => $booking->id, 'to_status' => 'confirmed', 'user_id' => $admin->id]);

        // PDF is only reachable by authorised admins
        $this->actingAs($admin)->get(route('admin.bookings.pdf', $booking))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_generic_status_change_cannot_confirm_and_respects_transitions(): void
    {
        $tour = $this->tour();
        $this->post(route('bookings.store', $tour), $this->bookingPayload());
        $booking = Booking::firstOrFail();
        $admin = $this->admin(['bookings']);

        $this->actingAs($admin)->patch(route('admin.bookings.status', $booking), ['status' => 'confirmed'])->assertSessionHas('error');
        $this->actingAs($admin)->patch(route('admin.bookings.status', $booking), ['status' => 'completed'])->assertSessionHas('error');
        $this->actingAs($admin)->patch(route('admin.bookings.status', $booking), ['status' => 'under_review'])->assertSessionHas('success');

        $this->assertSame(BookingStatus::UnderReview, $booking->fresh()->status);
        Mail::assertNotSent(BookingConfirmedMail::class);
    }

    public function test_failed_email_is_logged_without_losing_the_booking(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP non raggiungibile'));

        $tour = $this->tour();
        $this->post(route('bookings.store', $tour), $this->bookingPayload())->assertRedirect(route('bookings.thanks'));

        $this->assertSame(1, Booking::count(), 'The booking must be saved even when email fails');
        $log = EmailLog::where('type', 'booking_received')->firstOrFail();
        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('SMTP', $log->error);
    }
}
