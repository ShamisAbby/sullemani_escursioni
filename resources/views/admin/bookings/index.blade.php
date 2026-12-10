@extends('layouts.admin')
@section('title', 'Bookings')
@section('content')
<x-admin.page-header title="Bookings" subtitle="Requests only become bookings after you explicitly confirm them." />

<div class="a-pills mb-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('admin.bookings.index') }}" class="a-pill {{ ! request('stato') ? 'a-pill-active' : '' }}">All</a>
    @foreach (\App\Enums\BookingStatus::cases() as $s)
        <a href="{{ route('admin.bookings.index', ['stato' => $s->value]) }}" class="a-pill {{ request('stato') === $s->value ? 'a-pill-active' : '' }}">{{ $s->label() }} <span class="a-pill-count">{{ $counts[$s->value] ?? 0 }}</span></a>
    @endforeach
</div>

<form method="GET" class="a-filters mb-4 flex flex-wrap gap-2">
    <input type="hidden" name="stato" value="{{ request('stato') }}">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Reference, name, email, phone" class="a-input max-w-xs">
    <select name="tour" class="a-input max-w-xs"><option value="">All tours</option>@foreach ($tours as $t)<option value="{{ $t->id }}" @selected(request('tour') == $t->id)>{{ $t->title }}</option>@endforeach</select>
    <label class="flex items-center gap-1 text-sm text-slate-600">From <input type="date" name="dal" value="{{ request('dal') }}" class="a-input w-auto"></label>
    <label class="flex items-center gap-1 text-sm text-slate-600">to <input type="date" name="al" value="{{ request('al') }}" class="a-input w-auto"></label>
    <button class="a-btn a-btn-secondary">Filter</button>
</form>

<div class="a-card overflow-x-auto">
    <table class="a-table">
        <thead><tr><th>Reference</th><th>Customer</th><th>Tours</th><th>Date</th><th>People</th><th>Amount</th><th>Status</th><th>Received</th></tr></thead>
        <tbody class="divide-y divide-line/70">
        @forelse ($bookings as $b)
            <tr>
                <td class="whitespace-nowrap"><a href="{{ route('admin.bookings.show', $b) }}" class="a-link">{{ $b->reference }}</a></td>
                <td>{{ $b->full_name }}<div class="text-xs text-muted">{{ $b->email }}</div></td>
                <td class="text-slate-600">{{ \Illuminate\Support\Str::limit($b->tour_title, 45) }}@if ($b->option_name)<div class="text-xs text-muted">{{ $b->option_name }}</div>@endif</td>
                <td class="whitespace-nowrap">{{ $b->effectiveDate()->format('d/m/Y') }}</td>
                <td>{{ $b->adults + $b->children }}</td>
                <td class="whitespace-nowrap text-slate-600">
                    @if ($b->final_price){{ \App\Support\Money::format($b->final_price, $b->final_currency) }}
                    @elseif ($b->estimated_total)<span title="Estimate calculated by the system">~ {{ \App\Support\Money::format($b->estimated_total, $b->currency) }}</span>
                    @else <span class="text-slate-400">To be defined</span>@endif
                </td>
                <td><x-admin.badge :color="$b->status->badge()">{{ $b->status->label() }}</x-admin.badge></td>
                <td class="whitespace-nowrap text-xs text-muted">{{ $b->created_at->format('d/m/Y H:i') }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="py-12 text-center text-muted">No bookings found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection
