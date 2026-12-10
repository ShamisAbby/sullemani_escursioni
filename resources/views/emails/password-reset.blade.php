@extends('emails.layout', ['lang' => 'en', 'tone' => 'lagoon'])
@section('preheader', 'Reset the password of your administrator account. The link expires in '.$minutes.' minutes.')
@section('eyebrow', 'Account security')
@section('heading', 'Reset your password')
@section('intro', 'Hello '.$name.', we received a request to reset the password of your administrator account.')
@section('content')
@include('emails.partials.button', ['url' => $url, 'label' => 'Choose a new password', 'margin' => '0 0 6px'])

@include('emails.partials.notice', ['tone' => 'info', 'text' => 'The link expires in '.$minutes.' minutes. If you did not ask for a reset, ignore this email: your password stays the same.'])

<p style="margin:0;font-size:12px;line-height:19px;color:#6f7d7c;">Button not working? Copy this address into your browser:<br><a href="{{ $url }}" style="color:#236168;word-break:break-all;">{{ $url }}</a></p>
@endsection
