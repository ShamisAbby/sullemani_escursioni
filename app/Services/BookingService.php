<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\EmailLog;
use App\Models\Tour;
use App\Models\TourOption;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class BookingService
{
    public function __construct(
        protected PricingService $pricing,
        protected EmailService $emails,
        protected ConfirmationPdfService $pdfs,
    ) {
    }

    /**
     * Stores a booking request submitted from the public website.
     * Returns [Booking, bool $isDuplicate].
     *
     * @return array{0: Booking, 1: bool}
     */
    public function createRequest(Tour $tour, ?TourOption $option, array $data, ?string $ip = null, ?string $userAgent = null): array
    {
        $hash = hash('sha256', implode('|', [
            mb_strtolower(trim($data['email'])), $tour->id, $option?->id, $data['travel_date'],
            (int) $data['adults'], (int) ($data['children'] ?? 0),
        ]));

        // Same request submitted again in the last 30 minutes (double click, refresh, back button)
        $existing = Booking::where('submission_hash', $hash)->where('created_at', '>=', now()->subMinutes(30))->first();
        if ($existing) {
            return [$existing, true];
        }

        $adults = (int) $data['adults'];
        $children = (int) ($data['children'] ?? 0);
        $quote = $this->pricing->quote($tour, $option, $adults, $children);

        $booking = DB::transaction(function () use ($tour, $option, $data, $quote, $hash, $ip, $userAgent, $adults, $children) {
            $booking = new Booking([
                'travel_date' => $data['travel_date'],
                'adults' => $adults,
                'children' => $children,
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'country' => $data['country'] ?? null,
                'pickup_location' => $data['pickup_location'] ?? null,
                'special_requests' => $data['special_requests'] ?? null,
                'preferred_contact' => $data['preferred_contact'] ?? 'email',
            ]);

            $booking->reference = $this->generateReference();
            $booking->tour_id = $tour->id;
            $booking->tour_option_id = $option?->id;
            $booking->tour_title = $tour->title;
            $booking->option_name = $option?->name;
            $booking->unit_price = $quote['unit_price'];
            $booking->child_unit_price = $quote['child_unit_price'];
            $booking->price_basis = $quote['price_basis'];
            $booking->currency = $quote['currency'];
            $booking->estimated_total = $quote['estimated_total'];
            $booking->status = BookingStatus::Pending;
            $booking->privacy_accepted_at = now();
            $booking->submission_hash = $hash;
            $booking->ip_address = $ip;
            $booking->user_agent = $userAgent ? Str::limit($userAgent, 250, '') : null;
            $booking->save();

            BookingStatusHistory::create([
                'booking_id' => $booking->id,
                'from_status' => null,
                'to_status' => BookingStatus::Pending->value,
                'note' => 'Request submitted on the website',
            ]);

            return $booking;
        });

        // Emails are sent after the booking is safely stored; failures are logged, never lost.
        $this->emails->send('booking_received', $booking->email, booking: $booking);
        foreach (\App\Support\Settings::notificationEmails('bookings') as $address) {
            $this->emails->send('booking_admin', $address, booking: $booking);
        }

        return [$booking, false];
    }

    public function changeStatus(Booking $booking, BookingStatus $to, User $user, ?string $note = null): Booking
    {
        return DB::transaction(function () use ($booking, $to, $user, $note) {
            /** @var Booking $locked */
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($to === BookingStatus::Confirmed) {
                throw new RuntimeException('To confirm a booking use the "Confirm booking" action.');
            }

            if (! in_array($to, $locked->status->allowedTransitions(), true)) {
                throw new RuntimeException('Status change not allowed: from "'.$locked->status->label().'" to "'.$to->label().'".');
            }

            $from = $locked->status;
            $locked->status = $to;
            $locked->save();

            BookingStatusHistory::create([
                'booking_id' => $locked->id,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'user_id' => $user->id,
                'note' => $note,
            ]);

            ActivityLogger::log('booking.status', "Booking {$locked->reference}: {$from->label()} → {$to->label()}", $locked);

            return $locked;
        });
    }

    /**
     * Explicit confirmation by an authorised administrator.
     * Generates the PDF and emails it to the traveller exactly once.
     *
     * @return array{booking: Booking, pdf_ok: bool, email_status: ?string}
     */
    public function confirm(Booking $booking, array $data, User $user): array
    {
        $booking = DB::transaction(function () use ($booking, $data, $user) {
            /** @var Booking $locked */
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === BookingStatus::Confirmed) {
                throw new RuntimeException('This booking is already confirmed. Use "Resend confirmation" if the customer needs the PDF again.');
            }

            if (! $locked->status->canBeConfirmed()) {
                throw new RuntimeException('A booking with status "'.$locked->status->label().'" cannot be confirmed. Move it back to "Under review" first.');
            }

            $from = $locked->status;
            $locked->confirmed_date = $data['confirmed_date'];
            $locked->adults = (int) $data['adults'];
            $locked->children = (int) ($data['children'] ?? 0);
            $locked->final_price = $data['final_price'] !== null && $data['final_price'] !== '' ? $data['final_price'] : null;
            $locked->final_currency = $locked->final_price !== null ? ($data['final_currency'] ?? $locked->currency ?? 'USD') : null;
            $locked->confirmed_pickup = $data['confirmed_pickup'] ?? null;
            $locked->confirmation_message = $data['confirmation_message'] ?? null;
            $locked->status = BookingStatus::Confirmed;
            $locked->confirmed_at = now();
            $locked->confirmed_by = $user->id;
            $locked->save();

            BookingStatusHistory::create([
                'booking_id' => $locked->id,
                'from_status' => $from->value,
                'to_status' => BookingStatus::Confirmed->value,
                'user_id' => $user->id,
                'note' => 'Booking confirmed',
            ]);

            ActivityLogger::log('booking.confirmed', "Booking {$locked->reference} confirmed", $locked);

            return $locked;
        });

        $pdfOk = true;
        try {
            $this->pdfs->generate($booking);
        } catch (Throwable $e) {
            $pdfOk = false;
            report($e);
            ActivityLogger::log('booking.pdf_failed', "PDF generation failed for {$booking->reference}: ".Str::limit($e->getMessage(), 150), $booking);
        }

        $emailStatus = null;
        if ($pdfOk) {
            $alreadySent = EmailLog::where('booking_id', $booking->id)->where('type', 'booking_confirmed')
                ->whereIn('status', ['sent', 'queued'])->exists();

            if (! $alreadySent) {
                $log = $this->emails->send('booking_confirmed', $booking->email, booking: $booking);
                $emailStatus = $log->fresh()->status;
            }
        }

        return ['booking' => $booking->fresh(), 'pdf_ok' => $pdfOk, 'email_status' => $emailStatus];
    }

    /** Sends the confirmation again on explicit request of an administrator. */
    public function resendConfirmation(Booking $booking): EmailLog
    {
        if ($booking->status !== BookingStatus::Confirmed) {
            throw new RuntimeException('The confirmation PDF can only be sent for confirmed bookings.');
        }

        $this->pdfs->generate($booking);
        ActivityLogger::log('booking.confirmation_resent', "Confirmation resent for {$booking->reference}", $booking);

        return $this->emails->send('booking_confirmed', $booking->email, booking: $booking);
    }

    protected function generateReference(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $reference = 'SEZ-'.now()->format('y').'-'.$code;
        } while (Booking::where('reference', $reference)->exists());

        return $reference;
    }
}
