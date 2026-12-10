<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Tour;
use App\Models\TourOption;
use App\Services\BookingService;
use App\Support\Seo;
use App\Support\SpamGuard;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request, Tour $tour, BookingService $service)
    {
        abort_unless($tour->isPublished(), 404);

        if (SpamGuard::isSpam($request)) {
            return redirect()->route('bookings.thanks');
        }
        SpamGuard::assertHumanTiming($request);

        $data = $request->validated();
        $option = isset($data['tour_option_id']) ? TourOption::where('tour_id', $tour->id)->find($data['tour_option_id']) : null;

        [$booking] = $service->createRequest($tour, $option, $data, $request->ip(), $request->userAgent());

        return redirect()->route('bookings.thanks')->with('booking_reference', $booking->reference)
            ->with('booking_status_url', $booking->statusUrl());
    }

    public function thanks()
    {
        $reference = session('booking_reference');
        $statusUrl = session('booking_status_url');
        $seo = Seo::make('Grazie per la tua richiesta!', 'Abbiamo ricevuto la tua richiesta di prenotazione.')->noindex();

        return view('public.bookings.thanks', compact('reference', 'statusUrl', 'seo'));
    }

    /** Reached only through the signed link sent by email. */
    public function status(Booking $booking)
    {
        $booking->load('tour');
        $seo = Seo::make('Stato della prenotazione '.$booking->reference, 'Stato della tua richiesta di prenotazione.')->noindex();

        return response()->view('public.bookings.status', compact('booking', 'seo'))
            ->header('Cache-Control', 'no-store, private');
    }
}
