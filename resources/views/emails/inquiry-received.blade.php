@extends('emails.layout', ['lang' => 'it', 'tone' => 'lagoon'])
@php
    $first = \Illuminate\Support\Str::of($inquiry->name)->trim()->explode(' ')->first();
    $isQuote = $inquiry->type === 'quote';
@endphp
@section('preheader', $isQuote ? 'Abbiamo ricevuto la tua richiesta di preventivo: ti rispondiamo al più presto.' : 'Abbiamo ricevuto il tuo messaggio: ti rispondiamo al più presto.')
@section('eyebrow', $isQuote ? 'Richiesta di preventivo ricevuta' : 'Messaggio ricevuto')
@section('heading', 'Grazie, '.$first.'!')
@section('intro', $isQuote ? 'Abbiamo ricevuto la tua richiesta di preventivo e ti rispondiamo al più presto.' : 'Abbiamo ricevuto il tuo messaggio e ti rispondiamo al più presto.')
@section('content')
@if ($inquiry->tour_title || $inquiry->preferred_dates || $inquiry->travelers)
    @include('emails.partials.details', ['title' => 'La tua richiesta', 'margin' => '0 0 22px', 'rows' => [
        'Escursione' => $inquiry->tour_title,
        'Date' => $inquiry->preferred_dates,
        'Viaggiatori' => $inquiry->travelers,
    ]])
@endif

@include('emails.partials.message', ['label' => 'Il tuo messaggio', 'text' => $inquiry->message])

<p style="margin:0;font-size:15px;line-height:24px;">Nel frattempo puoi scoprire tutte le nostre esperienze a Zanzibar e in Tanzania.</p>
@include('emails.partials.button', ['url' => route('tours.index'), 'label' => 'Scopri le escursioni', 'variant' => 'secondary'])

<p style="margin:22px 0 0;">A presto,<br><span style="font-family:Georgia,serif;color:#163e43;">il team di {{ \App\Support\Settings::get('company_name') }}</span></p>
@endsection
