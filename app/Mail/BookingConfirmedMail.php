<?php

namespace App\Mail;

use App\Models\Booking;
use App\Services\ConfirmationPdfService;
use App\Support\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingConfirmedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Prenotazione confermata – '.$this->booking->reference.' – '.$this->booking->tour_title,
            replyTo: Settings::get('company_email') ? [new Address(Settings::get('company_email'), Settings::get('company_name'))] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.booking-confirmed');
    }

    /** The real PDF file is attached (not a link). */
    public function attachments(): array
    {
        $path = app(ConfirmationPdfService::class)->absolutePath($this->booking);

        return [
            Attachment::fromPath($path)
                ->as('Conferma-'.$this->booking->reference.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
