@extends('emails.layout', ['lang' => 'en', 'tone' => 'clay'])
{{-- Staff notification: English --}}
@php
    use App\Support\Money;
    $phoneDigits = preg_replace('/\D+/', '', (string) $booking->phone);
@endphp
@section('preheader', $booking->full_name.' – '.$booking->tour_title.' on '.$booking->travel_date->format('D d M Y').'. Waiting for your confirmation.')
@section('eyebrow', 'New booking request · '.$booking->reference)
@section('heading', $booking->tour_title)
@section('intro', $booking->full_name.' would like to book for '.$booking->travel_date->format('l j F Y').'.')
@section('content')
@include('emails.partials.badge', ['label' => 'Pending – waiting for your confirmation', 'tone' => 'pending'])

@include('emails.partials.details', ['title' => 'Booking', 'highlight' => 'Reference', 'rows' => [
    'Reference' => $booking->reference,
    'Tour' => $booking->tour_title,
    'Option' => $booking->option_name,
    'Requested date' => $booking->travel_date->format('l j F Y'),
    'Participants' => $booking->adults.' '.\Illuminate\Support\Str::plural('adult', $booking->adults).($booking->children ? ', '.$booking->children.' '.($booking->children == 1 ? 'child' : 'children') : ''),
    'Hotel / area' => $booking->pickup_location,
    'Estimated total' => $booking->estimated_total ? Money::format($booking->estimated_total, $booking->currency) : 'To be defined',
]])

@include('emails.partials.details', ['title' => 'Customer', 'margin' => '0 0 22px', 'rows' => [
    'Name' => $booking->full_name,
    'Email' => new \Illuminate\Support\HtmlString('<a href="mailto:'.e($booking->email).'" style="color:#236168;">'.e($booking->email).'</a>'),
    'Phone' => $booking->phone ? new \Illuminate\Support\HtmlString(e($booking->phone).($phoneDigits ? ' &nbsp;<a href="https://wa.me/'.$phoneDigits.'" style="color:#1f8f5a;font-weight:700;text-decoration:none;">WhatsApp</a>' : '')) : null,
    'Country' => $booking->country,
    'Preferred contact' => \App\Models\Booking::CONTACT_METHODS_EN[$booking->preferred_contact] ?? $booking->preferred_contact,
]])

@if ($booking->special_requests)
    @include('emails.partials.message', ['label' => 'Special requests', 'text' => $booking->special_requests])
@endif

@include('emails.partials.notice', ['tone' => 'info', 'text' => 'Nothing has been sent to the customer except an automatic "request received" email. The confirmation PDF is emailed only after you confirm the booking in the admin panel.'])

@include('emails.partials.button', ['url' => route('admin.bookings.show', $booking), 'label' => 'Review and confirm'])
<p style="margin:12px 0 0;font-size:13px;line-height:20px;color:#6f7d7c;">Requires an administrator login. Reply to this email to write directly to the customer.</p>
@endsection
