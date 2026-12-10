@extends('emails.layout', ['lang' => 'it', 'tone' => 'success'])
@php $first = \Illuminate\Support\Str::of($booking->full_name)->trim()->explode(' ')->first(); @endphp
@section('preheader', 'La tua escursione '.$booking->tour_title.' è confermata. In allegato il PDF di conferma.')
@section('eyebrow', 'Prenotazione confermata')
@section('heading', 'Ci vediamo a Zanzibar, '.$first.'!')
@section('intro', 'La tua prenotazione è confermata. Qui sotto trovi tutti i dettagli.')
@section('content')
@include('emails.partials.badge', ['label' => 'Confermata', 'tone' => 'success'])

@include('emails._summary', ['booking' => $booking, 'confirmed' => true])

@if ($booking->confirmation_message)
    @include('emails.partials.message', ['label' => 'Messaggio dal nostro team', 'text' => $booking->confirmation_message])
@endif

@include('emails.partials.notice', ['tone' => 'success', 'title' => 'Documento di conferma allegato', 'text' => 'Trovi il PDF «Conferma-'.$booking->reference.'.pdf» in allegato: ti consigliamo di salvarlo sul telefono e di mostrarlo il giorno dell\'escursione.'])

@include('emails.partials.steps', ['title' => 'La tua prenotazione', 'done' => 3, 'steps' => [
    ['Richiesta inviata', 'Abbiamo ricevuto la tua richiesta.'],
    ['Disponibilità verificata', 'Data e dettagli sono stati controllati.'],
    ['Confermata', 'Tutto pronto: ti aspettiamo!'],
]])

@include('emails.partials.button', ['url' => $booking->statusUrl(), 'label' => 'Vedi la tua prenotazione'])

<p style="margin:18px 0 0;font-size:14px;line-height:22px;color:#5d6b6a;">Hai bisogno di modificare qualcosa? Rispondi a questa email indicando il codice <strong style="color:#1f2b2b;">{{ $booking->reference }}</strong>.</p>
<p style="margin:22px 0 0;">Ti aspettiamo!<br><span style="font-family:Georgia,serif;color:#163e43;">il team di {{ \App\Support\Settings::get('company_name') }}</span></p>
@endsection
