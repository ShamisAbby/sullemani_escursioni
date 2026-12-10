@extends('layouts.admin')
@section('title', 'Analytics')
@section('content')
@php
    $totalVisitors = max(1, (int) $summary['visitors']['value']);
    $deviceTotal = max(1, $devices->sum('visitors'));
    $sourceMax = max(1, (int) $sources->max('visitors'));
    $pageMax = max(1, (int) $topPages->max('views'));
    $langMax = max(1, (int) $languages->max('visitors'));
    $deviceColors = ['mobile' => 'bg-lagoon-600', 'desktop' => 'bg-lagoon-300', 'tablet' => 'bg-clay-400'];
    $tourTitles = \App\Models\Tour::withTrashed()->whereIn('slug', $topPages->pluck('path')->filter(fn ($p) => str_starts_with($p, '/escursioni/'))->map(fn ($p) => substr($p, 12)))->pluck('title', 'slug');
    $pageName = function (string $path) use ($tourTitles) {
        return match (true) {
            str_starts_with($path, '/escursioni/') && isset($tourTitles[substr($path, 12)]) => $tourTitles[substr($path, 12)],
            $path === '/' => 'Homepage',
            $path === '/escursioni' => 'All tours',
            $path === '/contatti' => 'Contact',
            $path === '/richiedi-preventivo' => 'Quote request',
            $path === '/recensioni' => 'Reviews',
            $path === '/faq' => 'FAQ',
            $path === '/destinazioni' => 'Destinations',
            $path === '/tour-privati' => 'Private tours',
            $path === '/grazie-prenotazione' => 'Booking sent (thank-you)',
            $path === '/grazie-contatto' => 'Message sent (thank-you)',
            default => null,
        };
    };
@endphp

<x-admin.page-header title="Analytics" :subtitle="$analytics->label()">
    <x-slot:actions>
        <span class="inline-flex items-center gap-2 rounded-full border border-line bg-white px-3 py-1.5 text-xs font-medium text-slate-700" title="Visitors seen in the last 5 minutes">
            <span class="relative flex size-2">@if ($live)<span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-75 motion-reduce:hidden"></span>@endif<span class="relative inline-flex size-2 rounded-full {{ $live ? 'bg-emerald-500' : 'bg-slate-300' }}"></span></span>
            {{ $live }} online now
        </span>
    </x-slot:actions>
</x-admin.page-header>

<div class="mb-5">@include('admin.analytics._controls', ['route' => 'admin.analytics.index'])</div>

@if (! $trackingSince)
    <div class="mb-5 flex items-start gap-3 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
        <x-icon name="info" class="mt-0.5 size-4 shrink-0" />
        <p>Visitor tracking is active. Statistics will appear here as soon as people visit the website (your own visits while logged in are not counted). Booking and message figures already include past data.</p>
    </div>
@endif

@include('admin.analytics._kpis', ['keys' => ['visitors', 'views', 'bookings', 'conversion', 'inquiries', 'confirmed']])

<section class="a-card a-card-pad mt-6">
    <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="a-section-title">Traffic over time</h2>
        <p class="text-xs text-muted">{{ ['hour' => 'By hour', 'day' => 'By day', 'week' => 'By week', 'month' => 'By month'][$analytics->granularity] }}@if ($summary['views_per_visitor']) · {{ $summary['views_per_visitor'] }} pages per visitor @endif</p>
    </div>
    @include('admin.analytics._chart', ['series' => $series, 'granularity' => $analytics->granularity])
</section>

@include('admin.analytics._locations', ['locations' => $locations, 'analytics' => $analytics, 'summary' => $summary])

<div class="mt-6 grid grid-cols-[minmax(0,1fr)] gap-6 xl:grid-cols-3">
    <section class="a-card min-w-0 xl:col-span-2">
        <div class="a-card-head"><h2 class="a-section-title">Most viewed tours</h2><span class="text-xs text-muted">with booking requests in the same period</span></div>
        <div class="overflow-x-auto">
            <table class="a-table">
                <thead><tr><th>Tour</th><th class="text-right">Visitors</th><th class="text-right">Views</th><th class="text-right">Requests</th><th class="text-right">Conversion</th></tr></thead>
                <tbody>
                    @forelse ($topTours as $row)
                        <tr>
                            <td class="max-w-[22rem]">@if ($row->tour->trashed())<span class="block truncate text-muted">{{ $row->tour->title }} (deleted)</span>@else<a href="{{ route('admin.tours.edit', $row->tour) }}" class="block truncate font-medium text-slate-900 hover:text-lagoon-700">{{ $row->tour->title }}</a>@endif</td>
                            <td class="text-right tabular-nums">{{ number_format($row->visitors) }}</td>
                            <td class="text-right tabular-nums text-muted">{{ number_format($row->views) }}</td>
                            <td class="text-right tabular-nums">{{ $row->bookings }}</td>
                            <td class="text-right tabular-nums">{{ $row->visitors ? number_format($row->bookings / $row->visitors * 100, 1).'%' : '–' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-muted">No tour views in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="a-card a-card-pad min-w-0">
        <h2 class="a-section-title">Devices</h2>
        @if ($devices->sum('visitors'))
            <div class="mt-4 flex h-2.5 overflow-hidden rounded-full bg-line">
                @foreach ($devices as $d)
                    @if ($d->visitors)<div class="a-progress h-full {{ $deviceColors[$d->key] }}" style="width: {{ $d->visitors / $deviceTotal * 100 }}%"></div>@endif
                @endforeach
            </div>
            <ul class="mt-4 space-y-2.5 text-sm">
                @foreach ($devices as $d)
                    <li class="flex items-center gap-2.5">
                        <span class="size-2.5 rounded-sm {{ $deviceColors[$d->key] }}"></span>
                        <span class="flex-1 text-slate-700">{{ $d->name }}</span>
                        <span class="tabular-nums text-muted">{{ number_format($d->visitors) }}</span>
                        <span class="w-11 text-right font-medium tabular-nums text-slate-900">{{ round($d->visitors / $deviceTotal * 100) }}%</span>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="py-8 text-center text-sm text-muted">No data yet.</p>
        @endif

        <h2 class="a-section-title mt-8">Visitor language</h2>
        <ul class="mt-3 space-y-2.5 text-sm">
            @forelse ($languages as $l)
                <li>
                    <div class="flex justify-between"><span class="text-slate-700">{{ $l->name }}</span><span class="tabular-nums text-muted">{{ number_format($l->visitors) }}</span></div>
                    <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-canvas"><div class="a-progress h-full rounded-full bg-lagoon-400" style="width: {{ $l->visitors / $langMax * 100 }}%"></div></div>
                </li>
            @empty
                <li class="py-4 text-center text-muted">No data yet.</li>
            @endforelse
        </ul>
    </section>

    <section class="a-card min-w-0 xl:col-span-2">
        <div class="a-card-head"><h2 class="a-section-title">Most viewed pages</h2></div>
        <ul class="divide-y divide-line/70">
            @forelse ($topPages as $p)
                <li class="relative px-5 py-2.5 sm:px-6">
                    <div class="absolute inset-y-1 left-0 rounded-r-md bg-lagoon-50" style="width: {{ $p->views / $pageMax * 100 }}%" aria-hidden="true"></div>
                    <div class="relative flex items-center gap-3 text-sm">
                        <a href="{{ url($p->path) }}" target="_blank" rel="noopener" class="min-w-0 flex-1 truncate hover:text-lagoon-700">
                            @if ($name = $pageName($p->path))<span class="font-medium text-slate-900">{{ $name }}</span> <span class="text-xs text-muted">{{ $p->path }}</span>@else<span class="text-slate-800">{{ $p->path }}</span>@endif
                        </a>
                        <span class="w-16 text-right tabular-nums text-muted">{{ number_format($p->visitors) }}</span>
                        <span class="w-16 text-right font-medium tabular-nums text-slate-900">{{ number_format($p->views) }}</span>
                    </div>
                </li>
            @empty
                <li class="px-6 py-10 text-center text-sm text-muted">No page views in this period.</li>
            @endforelse
        </ul>
        @if ($topPages->isNotEmpty())
            <p class="flex justify-end gap-3 border-t border-line px-5 py-2 text-[0.7rem] text-muted sm:px-6"><span class="w-16 text-right">Visitors</span><span class="w-16 text-right">Views</span></p>
        @endif
    </section>

    <section class="a-card a-card-pad min-w-0">
        <h2 class="a-section-title">Traffic sources</h2>
        <p class="text-xs text-muted">How visitors arrived on the website</p>
        <ul class="mt-4 space-y-3 text-sm">
            @forelse ($sources as $s)
                <li>
                    <div class="flex justify-between gap-2"><span class="truncate text-slate-700">{{ $s->name === 'Direct' ? 'Direct / typed address' : $s->name }}</span><span class="tabular-nums text-muted">{{ number_format($s->visitors) }}</span></div>
                    <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-canvas"><div class="a-progress h-full rounded-full bg-clay-400" style="width: {{ $s->visitors / $sourceMax * 100 }}%"></div></div>
                </li>
            @empty
                <li class="py-4 text-center text-muted">No data yet.</li>
            @endforelse
        </ul>
    </section>
</div>

<p class="mt-6 flex items-start gap-2 text-xs text-muted">
    <x-icon name="shield" class="mt-px size-3.5 shrink-0" />
    Privacy-friendly statistics: no cookies, IP addresses are not stored (only an approximate country and city), and each visitor is counted once per day per device. Visits from logged-in staff and from search-engine bots are not counted. Data older than {{ \App\Models\PageView::RETENTION_MONTHS }} months is deleted automatically.
</p>
@endsection
