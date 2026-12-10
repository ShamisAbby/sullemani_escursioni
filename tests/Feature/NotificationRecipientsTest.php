<?php

namespace Tests\Feature;

use App\Mail\NewBookingAdminMail;
use App\Mail\NewInquiryAdminMail;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationRecipientsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_subscribes_from_profile_and_receives_new_bookings_and_inquiries(): void
    {
        Mail::fake();
        Settings::set(['booking_notification_emails' => 'shared@example.com', 'company_email' => 'info@example.com']);
        $staff = $this->admin(['bookings', 'inquiries'], ['email' => 'staff@example.com']);

        $this->actingAs($staff)->get(route('admin.profile.edit'))->assertOk()->assertSee('Email notifications');
        $this->actingAs($staff)->put(route('admin.profile.notifications'), [
            'notify_bookings' => '1', 'notify_inquiries' => '1', 'notification_email' => 'Prenotazioni@Example.com',
        ])->assertSessionHas('success');

        $this->assertSame(['shared@example.com', 'prenotazioni@example.com'], Settings::notificationEmails('bookings'));
        $this->actingAs($staff)->get(route('admin.dashboard'))->assertSee('prenotazioni@example.com')->assertSee("You're subscribed", false);
        auth()->logout();

        $tour = $this->tour();
        $this->post(route('bookings.store', $tour), $this->bookingPayload())->assertRedirect(route('bookings.thanks'));
        Mail::assertSent(NewBookingAdminMail::class, fn ($m) => $m->hasTo('prenotazioni@example.com'));
        Mail::assertSent(NewBookingAdminMail::class, fn ($m) => $m->hasTo('shared@example.com'));

        $this->post(route('inquiries.store'), ['name' => 'Anna', 'email' => 'anna@example.it', 'message' => 'Informazioni', 'privacy' => '1'] + $this->spamFields());
        Mail::assertSent(NewInquiryAdminMail::class, fn ($m) => $m->hasTo('prenotazioni@example.com'));
    }

    public function test_permissions_limit_what_an_admin_can_receive(): void
    {
        Settings::set(['booking_notification_emails' => '', 'company_email' => 'info@example.com']);
        $inquiriesOnly = $this->admin(['inquiries'], ['email' => 'desk@example.com']);

        $this->actingAs($inquiriesOnly)->put(route('admin.profile.notifications'), ['notify_bookings' => '1', 'notify_inquiries' => '1']);

        $inquiriesOnly->refresh();
        $this->assertFalse($inquiriesOnly->notify_bookings, 'cannot subscribe to bookings without the bookings permission');
        $this->assertTrue($inquiriesOnly->notify_inquiries);
        $this->assertSame(['desk@example.com'], Settings::notificationEmails('inquiries'));
        $this->assertSame(['info@example.com'], Settings::notificationEmails('bookings'), 'falls back to the company email');

        // Deactivated admins stop receiving emails
        $inquiriesOnly->forceFill(['is_active' => false])->save();
        $this->assertSame(['info@example.com'], Settings::notificationEmails('inquiries'));
    }

    public function test_invalid_address_is_rejected_and_admins_without_permissions_see_no_section(): void
    {
        $staff = $this->admin(['bookings']);
        $this->actingAs($staff)->put(route('admin.profile.notifications'), ['notify_bookings' => '1', 'notification_email' => 'not-an-email'])
            ->assertSessionHasErrors('notification_email');

        $this->actingAs($this->admin(['tours']))->get(route('admin.profile.edit'))->assertOk()->assertDontSee('Email notifications');
    }
}
