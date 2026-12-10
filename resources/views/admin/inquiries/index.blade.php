@extends('layouts.admin')
@section('title', 'Inquiries')
@section('content')
<x-admin.page-header title="Inquiries" subtitle="Messages from the contact form and quote requests." />
<div class="a-pills mb-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('admin.inquiries.index') }}" class="a-pill {{ ! request('stato') ? 'a-pill-active' : '' }}">All</a>
    @foreach (\App\Enums\InquiryStatus::cases() as $s)
        <a href="{{ route('admin.inquiries.index', ['stato' => $s->value]) }}" class="a-pill {{ request('stato') === $s->value ? 'a-pill-active' : '' }}">{{ $s->label() }} <span class="a-pill-count">{{ $counts[$s->value] ?? 0 }}</span></a>
    @endforeach
</div>
<form method="GET" class="a-filters mb-4 flex gap-2"><input type="hidden" name="stato" value="{{ request('stato') }}"><input type="search" name="q" value="{{ request('q') }}" placeholder="Name, email or text" class="a-input max-w-xs"><button class="a-btn a-btn-secondary">Search</button></form>
<div class="a-card overflow-x-auto">
    <table class="a-table">
        <thead><tr><th>From</th><th>Type</th><th>Message</th><th>Received</th><th>Status</th><th><span class="sr-only">Open</span></th></tr></thead>
        <tbody class="divide-y divide-line/70">
        @forelse ($inquiries as $i)
            @php $unread = $i->status === \App\Enums\InquiryStatus::New; $url = route('admin.inquiries.show', $i); @endphp
            <tr class="cursor-pointer {{ $unread ? 'bg-amber-50/40' : '' }}" onclick="if (!event.target.closest('a,button')) window.location='{{ $url }}'">
                <td>
                    <div class="flex items-start gap-2.5">
                        <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $unread ? 'bg-amber-500' : 'bg-transparent' }}" @if ($unread) title="Not opened yet" @endif></span>
                        <div class="min-w-0">
                            <a href="{{ $url }}" class="{{ $unread ? 'font-semibold text-slate-900' : 'font-medium text-slate-800' }} hover:text-lagoon-700 hover:underline">{{ $i->name }}</a>
                            <div class="text-xs text-muted">{{ $i->email }}</div>
                        </div>
                    </div>
                </td>
                <td class="text-slate-600">{{ $i->type === 'quote' ? 'Quote' : 'Contact' }}@if ($i->tour_title)<div class="text-xs text-muted">{{ \Illuminate\Support\Str::limit($i->tour_title, 40) }}</div>@endif</td>
                <td class="max-w-md {{ $unread ? 'text-slate-800' : 'text-slate-600' }}">{{ \Illuminate\Support\Str::limit($i->message, 110) }}</td>
                <td class="whitespace-nowrap text-xs text-muted">{{ $i->created_at->format('d/m/Y H:i') }}</td>
                <td><x-admin.badge :color="$i->status->badge()">{{ $i->status->label() }}</x-admin.badge></td>
                <td class="text-right"><a href="{{ $url }}" class="a-btn a-btn-secondary a-btn-sm">Open <x-icon name="arrow-right" class="size-3.5" /></a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-12 text-center text-muted">No inquiries.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $inquiries->links() }}</div>
@endsection
