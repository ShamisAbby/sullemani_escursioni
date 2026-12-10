{{--
    "Visitors by Location" card: world map with a dot per country + top countries table.
    Expects: $locations (Analytics::locations()), $analytics, $summary (Analytics::summary()).
--}}
@php
    $palette = ['#1f7ae0', '#15b8d0', '#10b981', '#8b5cf6', '#f43f5e', '#22c3e6', '#14b8a6', '#a855f7'];
    $rows = $locations['countries']->values()->map(function ($c, $i) use ($palette) { $c->color = $palette[$i % count($palette)]; return $c; });
    $visitors = $summary['visitors'];
    $periodText = match ($analytics->period) {
        'today' => 'vs. yesterday',
        'week' => 'vs. previous 7 days',
        'month' => 'vs. previous 30 days',
        'year' => 'vs. previous 12 months',
        default => 'vs. previous period',
    };
    $points = $rows->map(fn ($c) => ['name' => $c->name, 'city' => $c->city, 'lat' => $c->lat, 'lon' => $c->lon, 'visitors' => $c->visitors, 'color' => $c->color])->values();
@endphp
<section id="locations" class="a-card mt-6 scroll-mt-20 overflow-hidden">
    {{-- Header --}}
    <div class="flex flex-col gap-4 border-b border-line px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
        <div class="flex items-center gap-4">
            <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-[#1f7ae0] ring-1 ring-sky-100"><x-icon name="users" class="size-6" /></span>
            <div>
                <h2 class="text-lg font-semibold tracking-tight text-slate-900">Visitors by Location</h2>
                <p class="text-sm text-muted">Visitor traffic from around the world · {{ $analytics->label() }}</p>
            </div>
        </div>
        <div class="flex items-center gap-4">
            <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-[#1f7ae0] ring-1 ring-sky-100"><x-icon name="globe" class="size-6" /></span>
            <div>
                <p class="text-sm text-muted">Total Visitors</p>
                <p class="text-2xl font-bold tracking-tight text-slate-900 tabular-nums"><span x-data="countUp({{ (int) $visitors['value'] }})" x-text="value.toLocaleString('en')">{{ number_format($visitors['value']) }}</span></p>
            </div>
            @if ($visitors['change'] !== null)
                <div class="ml-2 flex items-start gap-1.5 {{ $visitors['change'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                    <x-icon :name="$visitors['change'] >= 0 ? 'arrow-up-right' : 'arrow-down-right'" class="mt-0.5 size-5" />
                    <div class="leading-tight">
                        <p class="text-base font-semibold tabular-nums">{{ $visitors['change'] > 0 ? '+' : '' }}{{ $visitors['change'] }}%</p>
                        <p class="text-xs text-muted">{{ $periodText }}</p>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-[minmax(0,1fr)] 2xl:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]">
        {{-- Map --}}
        <div class="relative flex items-center border-b border-line p-3 sm:p-5 2xl:border-b-0 2xl:border-r" x-data="visitorMap(@js($points))">
            <div class="absolute left-5 top-5 z-10 flex flex-col overflow-hidden rounded-lg border border-line bg-white shadow-sm sm:left-7 sm:top-7">
                <button type="button" @click="zoomIn()" class="inline-flex size-9 items-center justify-center text-slate-700 hover:bg-slate-50" aria-label="Zoom in"><x-icon name="plus" class="size-4" /></button>
                <span class="h-px bg-line"></span>
                <button type="button" @click="zoomOut()" :disabled="zoom <= 1" class="inline-flex size-9 items-center justify-center text-slate-700 hover:bg-slate-50 disabled:text-slate-300" aria-label="Zoom out"><x-icon name="minus" class="size-4" /></button>
            </div>
            <div x-ref="canvas" class="wm aspect-[960/470] w-full">
                <div class="flex size-full items-center justify-center text-sm text-muted">Loading map…</div>
            </div>
        </div>

        {{-- Table --}}
        <div class="min-w-0 px-5 py-4 sm:px-7">
            <div class="grid grid-cols-[minmax(0,1fr)_3.5rem_6.5rem] gap-3 border-b border-line pb-3 text-[0.7rem] font-semibold uppercase tracking-wider text-slate-500 sm:grid-cols-[minmax(10rem,1fr)_5rem_minmax(8rem,11rem)]">
                <span>Location</span><span>Visitors</span><span>% of total</span>
            </div>
            @forelse ($rows as $row)
                <div class="grid grid-cols-[minmax(0,1fr)_3.5rem_6.5rem] items-center gap-3 border-b border-line/70 py-3 last:border-0 sm:grid-cols-[minmax(10rem,1fr)_5rem_minmax(8rem,11rem)]">
                    <div class="flex min-w-0 items-center gap-3">
                        @if (is_file(public_path('images/flags/'.$row->code.'.svg')))
                            <img src="{{ asset('images/flags/'.$row->code.'.svg') }}" alt="" class="size-8 shrink-0 rounded-full object-cover ring-1 ring-black/5" loading="lazy">
                        @else
                            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[0.65rem] font-semibold uppercase text-slate-500">{{ $row->code }}</span>
                        @endif
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-slate-900">{{ $row->name }}</p>
                            <p class="truncate text-xs text-muted">{{ $row->city ? $row->city.', '.$row->name : 'City unknown' }}</p>
                        </div>
                    </div>
                    <span class="text-sm font-medium tabular-nums text-slate-900">{{ number_format($row->visitors) }}</span>
                    <div class="flex items-center gap-3">
                        <span class="w-11 shrink-0 text-sm tabular-nums text-slate-700">{{ number_format($row->share, 1) }}%</span>
                        <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100"><span class="a-progress block h-full rounded-full" style="width: {{ max(2, min(100, $row->share)) }}%; background: {{ $row->color }}"></span></span>
                    </div>
                </div>
            @empty
                <div class="py-12 text-center">
                    <x-icon name="globe" class="mx-auto size-8 text-slate-300" />
                    @if (! empty($locations['needs_migration']))
                        <p class="mt-3 text-sm font-medium text-slate-700">Location tracking is not switched on yet</p>
                        <p class="mx-auto mt-1 max-w-xs text-xs text-muted">Run <code class="rounded bg-slate-100 px-1">php artisan migrate</code> on this server to start recording visitor locations.</p>
                    @else
                        <p class="mt-3 text-sm font-medium text-slate-700">No location data for this period yet</p>
                        <p class="mx-auto mt-1 max-w-xs text-xs text-muted">Visitor locations are recorded for new visits to the website from now on.</p>
                    @endif
                </div>
            @endforelse
            @if ($rows->isNotEmpty() && $locations['unknown'] > 0)
                <p class="pt-2 text-xs text-muted">{{ number_format($locations['unknown']) }} {{ $locations['unknown'] === 1 ? 'visitor' : 'visitors' }} with unknown location</p>
            @endif
        </div>
    </div>
    <p class="border-t border-line px-5 py-2 text-right text-[0.65rem] text-muted sm:px-7">Approximate location from the visitor's network; IP addresses are not stored. <a href="https://db-ip.com" target="_blank" rel="noopener" class="underline hover:text-slate-700">IP Geolocation by DB-IP</a></p>
</section>
