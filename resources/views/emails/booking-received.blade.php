@extends('emails.layout', ['lang' => 'it', 'tone' => 'lagoon'])
@php $first = \Illuminate\Support\Str::of($booking->full_name)->trim()->explode(' ')->first(); @endphp
@section('preheader', 'Abbiamo ricevuto la tua richiesta per '.$booking->tour_title.' – codice '.$booking->reference.'.')
@section('eyebrow', 'Richiesta ricevuta')
@section('heading', 'Grazie, '.$first.'!')
@section('intro', 'Abbiamo ricevuto la tua richiesta di prenotazione per «'.$booking->tour_title.'».')
@section('content')
@include('emails.partials.badge', ['label' => 'In attesa di conferma', 'tone' => 'pending'])

@include('emails._summary', ['booking' => $booking])

@include('emails.partials.notice', ['tone' => 'warning', 'title' => 'La prenotazione non è ancora confermata', 'text' => 'Verifichiamo la disponibilità e ti contattiamo al più presto. Nessun pagamento è richiesto adesso.'])

@if ($booking->special_requests)
    @include('emails.partials.message', ['label' => 'Le tue richieste', 'text' => $booking->special_requests])
@endif

@include('emails.partials.steps', ['done' => 1, 'steps' => [
    ['Richiesta inviata', 'Abbiamo ricevuto tutti i dettagli.'],
    ['Verifica della disponibilità', 'Controlliamo data, posti e dettagli dell\'escursione.'],
    ['Conferma con PDF', 'Ricevi la conferma definitiva con il documento PDF allegato.'],
]])

@include('emails.partials.button', ['url' => $booking->statusUrl(), 'label' => 'Vedi lo stato della richiesta'])

<p style="margin:18px 0 0;font-size:14px;line-height:22px;color:#5d6b6a;">Per qualsiasi domanda rispondi a questa email indicando il codice <strong style="color:#1f2b2b;">{{ $booking->reference }}</strong>.</p>
<p style="margin:22px 0 0;">A presto,<br><span style="font-family:Georgia,serif;color:#163e43;">il team di {{ \App\Support\Settings::get('company_name') }}</span></p>
@endsection
