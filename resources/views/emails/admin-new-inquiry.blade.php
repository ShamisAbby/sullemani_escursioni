@extends('emails.layout', ['lang' => 'en', 'tone' => 'clay'])
{{-- Staff notification: English --}}
@php
    $isQuote = $inquiry->type === 'quote';
    $phoneDigits = preg_replace('/\D+/', '', (string) $inquiry->phone);
@endphp
@section('preheader', $inquiry->name.': '.\Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', (string) $inquiry->message), 100))
@section('eyebrow', $isQuote ? 'New quote request' : 'New message from the website')
@section('heading', $inquiry->name)
@section('intro', $isQuote ? 'wants a quote'.($inquiry->tour_title ? ' for «'.$inquiry->tour_title.'»' : '').'.' : 'sent a message through the contact form.')
@section('content')
@include('emails.partials.details', ['title' => 'Contact', 'margin' => '0 0 22px', 'rows' => [
    'Name' => $inquiry->name,
    'Email' => new \Illuminate\Support\HtmlString('<a href="mailto:'.e($inquiry->email).'" style="color:#236168;">'.e($inquiry->email).'</a>'),
    'Phone' => $inquiry->phone ? new \Illuminate\Support\HtmlString(e($inquiry->phone).($phoneDigits ? ' &nbsp;<a href="https://wa.me/'.$phoneDigits.'" style="color:#1f8f5a;font-weight:700;text-decoration:none;">WhatsApp</a>' : '')) : null,
    'Tour' => $inquiry->tour_title,
    'Dates' => $inquiry->preferred_dates,
    'Travellers' => $inquiry->travelers,
]])

@include('emails.partials.message', ['label' => 'Message (as written by the customer)', 'text' => $inquiry->message])

@include('emails.partials.button', ['url' => route('admin.inquiries.show', $inquiry), 'label' => 'Open in admin panel'])
<p style="margin:12px 0 0;font-size:13px;line-height:20px;color:#6f7d7c;">Reply to this email to answer the customer directly.</p>
@endsection
