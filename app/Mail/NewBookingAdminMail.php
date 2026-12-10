<?php

namespace App\Mail;

use App\Models\Booking;
use App\Support\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewBookingAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New booking request '.$this->booking->reference.' – '.$this->booking->tour_title,
            replyTo: [new Address($this->booking->email, $this->booking->full_name)],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admin-new-booking');
    }
}
