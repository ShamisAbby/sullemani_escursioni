@extends('emails.layout', ['lang' => 'en', 'tone' => 'success'])
@section('preheader', 'Your email settings work: messages from the website will be delivered.')
@section('eyebrow', 'Test email')
@section('heading', 'Your email is working')
@section('intro', 'This message was sent from the admin panel to check the email settings.')
@section('content')
@include('emails.partials.badge', ['label' => 'Delivered', 'tone' => 'success'])

@include('emails.partials.details', ['title' => 'Sent with', 'rows' => [
    'Server' => config('mail.default') === 'smtp' ? config('mail.mailers.smtp.host').':'.config('mail.mailers.smtp.port') : config('mail.default'),
    'Sender' => config('mail.from.name').' <'.config('mail.from.address').'>',
    'Sent' => now()->format('l j F Y, H:i'),
]])

<p style="margin:0;">Booking confirmations, PDFs and notifications will look like this email.</p>
@include('emails.partials.button', ['url' => route('admin.dashboard'), 'label' => 'Open the admin panel', 'variant' => 'secondary'])
@endsection
