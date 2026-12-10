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

class BookingReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Abbiamo ricevuto la tua richiesta – '.$this->booking->reference,
            replyTo: Settings::get('company_email') ? [new Address(Settings::get('company_email'), Settings::get('company_name'))] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.booking-received');
    }
}
