{{-- Booking summary card used in customer emails. $booking, optional $confirmed --}}
@php
    use App\Support\Money;
    $isConfirmed = $confirmed ?? false;
    $date = $isConfirmed ? $booking->effectiveDate() : $booking->travel_date;
@endphp
@include('emails.partials.details', [
    'title' => $isConfirmed ? 'La tua escursione' : 'Riepilogo della richiesta',
    'highlight' => 'Codice',
    'rows' => [
        'Codice' => $booking->reference,
        'Escursione' => $booking->tour_title,
        'Opzione' => $booking->option_name,
        'Data' => $date ? ucfirst($date->locale('it')->translatedFormat('l j F Y')) : null,
        'Partecipanti' => $booking->adults.' '.($booking->adults == 1 ? 'adulto' : 'adulti').($booking->children ? ', '.$booking->children.' '.($booking->children == 1 ? 'bambino' : 'bambini') : ''),
        'Hotel / zona' => $isConfirmed ? ($booking->confirmed_pickup ?: $booking->pickup_location) : $booking->pickup_location,
        'Prezzo' => $isConfirmed
            ? ($booking->final_price ? Money::format($booking->final_price, $booking->final_currency) : null)
            : ($booking->estimated_total ? Money::format($booking->estimated_total, $booking->currency).' (indicativo)' : 'Su richiesta'),
    ],
])
