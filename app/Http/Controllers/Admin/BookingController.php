<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Tour;
use App\Services\BookingService;
use App\Services\ConfirmationPdfService;
use App\Services\EmailService;
use App\Support\ActivityLogger;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class BookingController extends Controller
{
    public function __construct(protected BookingService $bookings)
    {
    }

    public function index(Request $request)
    {
        $bookings = Booking::query()
            ->when($request->filled('stato'), fn ($q) => $q->where('status', $request->input('stato')))
            ->when($request->filled('tour'), fn ($q) => $q->where('tour_id', $request->integer('tour')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->input('q').'%';
                $q->where(fn ($q) => $q->where('reference', 'like', $term)->orWhere('full_name', 'like', $term)
                    ->orWhere('email', 'like', $term)->orWhere('phone', 'like', $term));
            })
            ->when($request->filled('dal'), fn ($q) => $q->whereDate('travel_date', '>=', $request->date('dal')))
            ->when($request->filled('al'), fn ($q) => $q->whereDate('travel_date', '<=', $request->date('al')))
            ->latest()->paginate(25)->withQueryString();

        $counts = Booking::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $tours = Tour::withTrashed()->ordered()->get(['id', 'title']);

        return view('admin.bookings.index', compact('bookings', 'counts', 'tours'));
    }

    public function show(Booking $booking)
    {
        $booking->load(['tour', 'option', 'history.user', 'notes.user', 'emailLogs', 'confirmer']);

        return view('admin.bookings.show', [
            'booking' => $booking,
            'currencies' => Money::CURRENCIES,
            'transitions' => $booking->status->allowedTransitions(),
        ]);
    }

    /** Edit the details the traveller supplied (date, participants, contact, pickup). */
    public function update(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'travel_date' => ['required', 'date'],
            'adults' => ['required', 'integer', 'min:1', 'max:200'],
            'children' => ['nullable', 'integer', 'min:0', 'max:200'],
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['required', 'string', 'max:40'],
            'country' => ['nullable', 'string', 'max:80'],
            'pickup_location' => ['nullable', 'string', 'max:190'],
            'special_requests' => ['nullable', 'string', 'max:2000'],
            'preferred_contact' => ['required', Rule::in(array_keys(Booking::CONTACT_METHODS))],
            'payment_status' => ['required', Rule::in(array_keys(Booking::PAYMENT_STATUSES))],
            'amount_paid' => ['nullable', 'numeric', 'min:0'],
            'payment_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $data['children'] = (int) ($data['children'] ?? 0);
        $booking->fill($data);
        $booking->payment_status = $data['payment_status'];
        $booking->amount_paid = $data['amount_paid'] ?? null;
        $booking->payment_notes = $data['payment_notes'] ?? null;
        $changes = array_keys($booking->getDirty());
        $booking->save();

        if ($changes) {
            ActivityLogger::log('booking.updated', "Booking {$booking->reference} edited", $booking, ['fields' => $changes]);
        }

        return back()->with('success', 'Booking details updated.');
    }

    public function status(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(BookingStatus::class)],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->bookings->changeStatus($booking, BookingStatus::from($data['status']), $request->user(), $data['note'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Status updated.');
    }

    public function confirm(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'confirmed_date' => ['required', 'date'],
            'adults' => ['required', 'integer', 'min:1', 'max:200'],
            'children' => ['nullable', 'integer', 'min:0', 'max:200'],
            'final_price' => ['nullable', 'numeric', 'gt:0', 'max:10000000'],
            'final_currency' => ['nullable', Rule::in(array_keys(Money::CURRENCIES))],
            'confirmed_pickup' => ['nullable', 'string', 'max:190'],
            'confirmation_message' => ['nullable', 'string', 'max:3000'],
            'confirm' => ['accepted'],
        ], ['confirm.accepted' => 'Tick the box to confirm that availability and details have been checked.']);

        try {
            $result = $this->bookings->confirm($booking, $data, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (! $result['pdf_ok']) {
            return back()->with('error', 'Booking confirmed, but the PDF could not be generated and the email was NOT sent. Use "Regenerate PDF" and then "Resend confirmation".');
        }

        return back()->with(
            $result['email_status'] === 'failed' ? 'error' : 'success',
            match ($result['email_status']) {
                'sent' => 'Booking confirmed. The PDF was sent to the customer.',
                'queued' => 'Booking confirmed. The email with the PDF is queued for sending.',
                'failed' => 'Booking confirmed, but the email could not be sent. Check the email settings and use "Retry".',
                default => 'Booking confirmed.',
            }
        );
    }

    public function resend(Booking $booking)
    {
        try {
            $log = $this->bookings->resendConfirmation($booking);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Could not resend the confirmation: '.$e->getMessage());
        }

        return back()->with($log->fresh()->status === 'failed' ? 'error' : 'success',
            $log->fresh()->status === 'failed' ? 'Sending failed. See the email log for details.' : 'Confirmation resent to the customer.');
    }

    public function message(Request $request, Booking $booking, EmailService $emails)
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $log = $emails->send('booking_message', $booking->email, booking: $booking, payload: $data);
        $booking->notes()->create(['user_id' => $request->user()->id, 'body' => "Email sent to customer: \"{$data['subject']}\"\n\n{$data['body']}"]);
        ActivityLogger::log('booking.message', "Message sent for {$booking->reference}", $booking);

        return back()->with($log->fresh()->status === 'failed' ? 'error' : 'success',
            $log->fresh()->status === 'failed' ? 'Sending failed. See the email log for details.' : 'Message sent.');
    }

    public function note(Request $request, Booking $booking)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']]);
        $booking->notes()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);

        return back()->with('success', 'Internal note added.');
    }

    public function pdf(Booking $booking, ConfirmationPdfService $pdfs)
    {
        abort_unless($booking->status === BookingStatus::Confirmed || $booking->confirmed_at, 404);

        return response()->file($pdfs->absolutePath($booking), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Conferma-'.$booking->reference.'.pdf"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function regeneratePdf(Booking $booking, ConfirmationPdfService $pdfs)
    {
        if (! $booking->confirmed_at) {
            return back()->with('error', 'The PDF is only available for confirmed bookings.');
        }

        try {
            $pdfs->generate($booking);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'PDF generation failed: '.$e->getMessage());
        }

        ActivityLogger::log('booking.pdf_regenerated', "PDF regenerated for {$booking->reference}", $booking);

        return back()->with('success', 'PDF regenerated.');
    }
}
