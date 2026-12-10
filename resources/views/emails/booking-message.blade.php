@extends('emails.layout', ['lang' => 'it', 'tone' => 'lagoon'])
@php $first = \Illuminate\Support\Str::of($booking->full_name)->trim()->explode(' ')->first(); @endphp
@section('preheader', \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $messageBody), 110))
@section('eyebrow', 'Messaggio sulla tua richiesta')
@section('heading', $messageSubject)
@section('content')
<p style="margin:0 0 16px;">Ciao {{ $first }},</p>
<div style="margin:0 0 6px;font-size:15px;line-height:25px;">{!! nl2br(e($messageBody)) !!}</div>

@include('emails.partials.details', ['margin' => '26px 0 0', 'rows' => [
    'Codice' => $booking->reference,
    'Escursione' => $booking->tour_title,
    'Data richiesta' => $booking->travel_date ? ucfirst($booking->travel_date->locale('it')->translatedFormat('l j F Y')) : null,
], 'highlight' => 'Codice'])

@include('emails.partials.button', ['url' => $booking->statusUrl(), 'label' => 'Vedi la tua richiesta', 'variant' => 'secondary'])

<p style="margin:22px 0 0;">Un saluto,<br><span style="font-family:Georgia,serif;color:#163e43;">il team di {{ \App\Support\Settings::get('company_name') }}</span></p>
@endsection
