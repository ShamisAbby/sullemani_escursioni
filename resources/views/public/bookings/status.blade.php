@extends('layouts.public')

@php
    use App\Enums\BookingStatus;
    $s = $booking->status;
    $message = match ($s) {
        BookingStatus::Pending => 'Abbiamo ricevuto la tua richiesta e la stiamo esaminando.',
        BookingStatus::UnderReview => 'Stiamo verificando la disponibilità per le tue date.',
        BookingStatus::AwaitingPayment => 'Ti abbiamo inviato le istruzioni per completare la prenotazione.',
        BookingStatus::Confirmed => 'La tua prenotazione è confermata. Trovi il PDF di conferma nell\'email che ti abbiamo inviato.',
        BookingStatus::Rejected => 'Purtroppo non è stato possibile confermare la richiesta. Contattaci per valutare un\'alternativa.',
        BookingStatus::Cancelled => 'Questa prenotazione è stata annullata.',
        BookingStatus::Completed => 'Grazie per aver viaggiato con noi!',
    };
@endphp

@section('content')
<section class="page-intro container-site py-16 lg:py-24">
    <div class="mx-auto max-w-2xl">
        <p class="text-sm text-stone">Richiesta {{ $booking->reference }}</p>
        <h1 class="mt-2 text-4xl text-lagoon-800">Stato: {{ mb_strtolower($s->itLabel()) }}</h1>
        <p class="mt-4 text-lg text-stone">{{ $message }}</p>

        <dl class="mt-10 divide-y divide-mist rounded-card border border-mist bg-white">
            <div class="flex justify-between gap-4 px-5 py-4"><dt class="text-stone">Escursione</dt><dd class="text-right font-semibold">{{ $booking->tour_title }}</dd></div>
            @if ($booking->option_name)
                <div class="flex justify-between gap-4 px-5 py-4"><dt class="text-stone">Opzione</dt><dd class="text-right">{{ $booking->option_name }}</dd></div>
            @endif
            <div class="flex justify-between gap-4 px-5 py-4"><dt class="text-stone">Data</dt><dd class="text-right">{{ $booking->effectiveDate()->translatedFormat('l j F Y') }}</dd></div>
            <div class="flex justify-between gap-4 px-5 py-4"><dt class="text-stone">Partecipanti</dt><dd class="text-right">{{ $booking->adults }} adulti{{ $booking->children ? ', '.$booking->children.' bambini' : '' }}</dd></div>
            @if ($s === BookingStatus::Confirmed && $booking->final_price)
                <div class="flex justify-between gap-4 px-5 py-4"><dt class="text-stone">Prezzo confermato</dt><dd class="text-right font-semibold">{{ \App\Support\Money::format($booking->final_price, $booking->final_currency) }}</dd></div>
            @endif
            @if ($s === BookingStatus::Confirmed && $booking->confirmed_pickup)
                <div class="flex justify-between gap-4 px-5 py-4"><dt class="text-stone">Ritrovo</dt><dd class="text-right">{{ $booking->confirmed_pickup }}</dd></div>
            @endif
        </dl>

        <div class="mt-10 flex flex-wrap gap-3">
            @if ($wa = \App\Support\Settings::whatsappUrl('Ciao! Vi scrivo per la richiesta '.$booking->reference.'.'))
                <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-whatsapp"><x-icon name="whatsapp" /> Scrivici su WhatsApp</a>
            @endif
            <a href="{{ route('contact') }}" class="btn btn-outline">Contattaci</a>
        </div>
    </div>
</section>
@endsection
