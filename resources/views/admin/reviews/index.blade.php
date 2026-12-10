@extends('layouts.admin')
@section('title', 'Reviews')
@section('content')
<x-admin.page-header title="Reviews" subtitle="No review appears on the website without your approval.">
    <x-slot:actions><a href="{{ route('admin.reviews.create') }}" class="a-btn a-btn-secondary">Import verified review</a></x-slot:actions>
</x-admin.page-header>
<div class="a-pills mb-4 flex gap-2 text-sm">
    @foreach (['pending' => 'To moderate', 'approved' => 'Approved', 'rejected' => 'Rejected', 'tutte' => 'All'] as $v => $l)
        <a href="{{ route('admin.reviews.index', ['stato' => $v]) }}" class="a-pill {{ $status === $v ? 'a-pill-active' : '' }}">{{ $l }} @if ($v !== 'tutte')<span class="a-pill-count">{{ $counts[$v] ?? 0 }}</span>@endif</a>
    @endforeach
</div>
<div class="space-y-4">
    @forelse ($reviews as $r)
        <div class="a-card a-card-pad">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="font-semibold">{{ str_repeat('★', $r->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $r->rating) }}</span> {{ $r->title }}</p>
                    <p class="text-xs text-muted">{{ $r->name }}@if ($r->country), {{ $r->country }}@endif · {{ $r->email }} · {{ $r->tour?->title ?? 'General review' }} · {{ $r->created_at->format('d/m/Y') }}
                        · Source: {{ $r->source === 'website' ? 'website form' : 'imported ('.$r->source_note.')' }}</p>
                </div>
                <x-admin.badge :color="$r->status->badge()">{{ $r->status->label() }}</x-admin.badge>
            </div>
            <p class="mt-3 whitespace-pre-line text-sm text-slate-700">{{ $r->body }}</p>
            <div class="mt-4 flex flex-wrap gap-2">
                @if ($r->status->value !== 'approved')
                    <form method="POST" action="{{ route('admin.reviews.moderate', $r) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="approved"><button class="a-btn a-btn-success a-btn-sm">Approve and publish</button></form>
                @endif
                @if ($r->status->value !== 'rejected')
                    <form method="POST" action="{{ route('admin.reviews.moderate', $r) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="rejected"><button class="a-btn a-btn-secondary a-btn-sm">Reject</button></form>
                @endif
                <a href="{{ route('admin.reviews.edit', $r) }}" class="a-btn a-btn-primary a-btn-sm"><x-icon name="pencil" class="size-3.5" /> Edit</a>
                <form method="POST" action="{{ route('admin.reviews.destroy', $r) }}" data-confirm="Permanently delete this review?">@csrf @method('DELETE')<button class="a-btn a-btn-sm text-rose-600 hover:bg-rose-50">Delete</button></form>
            </div>
        </div>
    @empty
        <div class="a-card a-card-pad py-12 text-center text-muted">No reviews in this section.</div>
    @endforelse
</div>
<div class="mt-4">{{ $reviews->links() }}</div>
@endsection
