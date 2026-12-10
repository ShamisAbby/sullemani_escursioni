@extends('layouts.admin')
@php $wa = preg_replace('/\D+/', '', (string) $inquiry->phone); @endphp
@section('title', 'Inquiry from '.$inquiry->name)
@section('content')
<x-admin.page-header :title="($inquiry->type === 'quote' ? 'Quote request' : 'Message').' from '.$inquiry->name" :subtitle="'Received on '.$inquiry->created_at->format('d/m/Y H:i')" :back="route('admin.inquiries.index')" />
<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
    <div class="a-card a-card-pad">
        <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
            <div><dt class="text-muted">Email</dt><dd class="font-medium"><a href="mailto:{{ $inquiry->email }}" class="a-link">{{ $inquiry->email }}</a></dd></div>
            <div><dt class="text-muted">Phone</dt><dd class="font-medium">{{ $inquiry->phone ?: '—' }}</dd></div>
            <div><dt class="text-muted">Excursion</dt><dd class="font-medium">{{ $inquiry->tour_title ?: '—' }}</dd></div>
            <div><dt class="text-muted">Preferred dates</dt><dd class="font-medium">{{ $inquiry->preferred_dates ?: '—' }}</dd></div>
            <div><dt class="text-muted">Travellers</dt><dd class="font-medium">{{ $inquiry->travelers ?: '—' }}</dd></div>
        </dl>
        <h2 class="a-h2 mt-6">Message</h2>
        <div class="mt-2 whitespace-pre-line rounded-md bg-canvas p-4 text-sm">{{ $inquiry->message }}</div>
        <div class="mt-5 flex flex-wrap gap-2">
            <a href="mailto:{{ $inquiry->email }}?subject={{ rawurlencode('Re: la tua richiesta a '.\App\Support\Settings::get('company_name')) }}" class="a-btn a-btn-primary a-btn-sm">Reply by email</a>
            @if (strlen($wa) >= 8)<a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="a-btn a-btn-success a-btn-sm">WhatsApp</a>@endif
        </div>
    </div>
    <form method="POST" action="{{ route('admin.inquiries.update', $inquiry) }}" class="a-card a-card-pad space-y-4">
        @csrf @method('PUT')
        <x-admin.select name="status" label="Status" :options="\App\Enums\InquiryStatus::options()" :value="$inquiry->status" />
        <x-admin.textarea name="internal_notes" label="Internal notes" :value="$inquiry->internal_notes" rows="6" />
        <button class="a-btn a-btn-primary w-full">Save</button>
        <div class="space-y-1 border-t border-line pt-3 text-xs text-muted">
            @if ($inquiry->opened_at)<p class="flex items-center gap-1.5"><x-icon name="check" class="size-3.5 text-emerald-600" /> Opened {{ $inquiry->opened_at->format('d/m/Y H:i') }}@if ($inquiry->opener) by {{ $inquiry->opener->name }}@endif</p>@endif
            @if ($inquiry->handler)<p>Last updated by {{ $inquiry->handler->name }}</p>@endif
        </div>
    </form>
</div>
@endsection
