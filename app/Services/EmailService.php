<?php

namespace App\Services;

use App\Jobs\SendLoggedEmail;
use App\Mail\BookingConfirmedMail;
use App\Mail\BookingMessageMail;
use App\Mail\BookingReceivedMail;
use App\Mail\InquiryReceivedMail;
use App\Mail\NewBookingAdminMail;
use App\Mail\NewInquiryAdminMail;
use App\Models\Booking;
use App\Models\EmailLog;
use App\Models\Inquiry;
use Illuminate\Mail\Mailable;
use InvalidArgumentException;

/**
 * Every outgoing email is recorded in email_logs and delivered by the SendLoggedEmail job.
 * With QUEUE_CONNECTION=sync the job runs immediately; with "database" a queue worker sends it.
 * Failed deliveries stay visible in the admin and can be retried.
 */
class EmailService
{
    public function send(string $type, string $recipient, ?Booking $booking = null, ?Inquiry $inquiry = null, array $payload = []): EmailLog
    {
        $mailable = $this->build($type, $booking, $inquiry, $payload);

        $log = EmailLog::create([
            'booking_id' => $booking?->id,
            'inquiry_id' => $inquiry?->id,
            'type' => $type,
            'recipient' => $recipient,
            'subject' => $mailable->envelope()->subject ?? $type,
            'status' => 'queued',
            'payload' => $payload ?: null,
        ]);

        SendLoggedEmail::dispatch($log->id);

        return $log;
    }

    public function retry(EmailLog $log): EmailLog
    {
        $log->update(['status' => 'queued', 'error' => null]);
        SendLoggedEmail::dispatch($log->id);

        return $log->fresh();
    }

    public function build(string $type, ?Booking $booking = null, ?Inquiry $inquiry = null, array $payload = []): Mailable
    {
        return match ($type) {
            'booking_received' => new BookingReceivedMail($booking ?? throw new InvalidArgumentException('booking required')),
            'booking_admin' => new NewBookingAdminMail($booking ?? throw new InvalidArgumentException('booking required')),
            'booking_confirmed' => new BookingConfirmedMail($booking ?? throw new InvalidArgumentException('booking required')),
            'booking_message' => new BookingMessageMail($booking ?? throw new InvalidArgumentException('booking required'), $payload['subject'] ?? '', $payload['body'] ?? ''),
            'inquiry_admin' => new NewInquiryAdminMail($inquiry ?? throw new InvalidArgumentException('inquiry required')),
            'inquiry_received' => new InquiryReceivedMail($inquiry ?? throw new InvalidArgumentException('inquiry required')),
            default => throw new InvalidArgumentException("Unknown email type {$type}"),
        };
    }
}
