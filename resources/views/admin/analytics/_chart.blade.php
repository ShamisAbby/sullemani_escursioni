{{-- Visitors (line) and page views (bars) over the period. Expects $series (collection) and $granularity. --}}
@php
    $maxViews = max(1, (int) $series->max('views'), (int) $series->max('visitors'));
    $step = $maxViews <= 5 ? 1 : (int) (10 ** floor(log10($maxViews)));
    $nice = (int) (ceil($maxViews / $step) * $step);
    if ($nice / $step < 3) { $step = max(1, $step / 2); $nice = (int) (ceil($maxViews / $step) * $step); }
    $n = $series->count();
    $x = fn ($i) => $n > 1 ? ($i + 0.5) / $n * 100 : 50;
    $y = fn ($v) => 100 - ($v / $nice * 100);
    $line = $series->values()->map(fn ($p, $i) => round($x($i), 3).','.round($y($p['visitors']), 3))->implode(' ');
    $area = 'M'.round($x(0), 3).',100 L'.$series->values()->map(fn ($p, $i) => round($x($i), 3).','.round($y($p['visitors']), 3))->implode(' L').' L'.round($x($n - 1), 3).',100 Z';
    $labelEvery = max(1, (int) ceil($n / 12));
    $points = $series->values()->map(fn ($p, $i) => $p + ['x' => round($x($i), 3), 'y' => round($y($p['visitors']), 3)]);
@endphp
<div x-data="{ i: null, pts: @js($points) }" class="select-none">
    <div class="mb-3 flex flex-wrap items-center gap-4 text-xs text-muted">
        <span class="inline-flex items-center gap-1.5"><span class="h-0.5 w-4 rounded bg-lagoon-600"></span> Visitors</span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-lagoon-200"></span> Page views</span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-clay-500"></span> Booking requests</span>
    </div>
    <div class="flex gap-2">
        {{-- y axis --}}
        <div class="relative h-56 w-8 shrink-0 text-right text-[0.65rem] tabular-nums text-muted">
            @for ($v = 0; $v <= $nice; $v += $step)
                <span class="absolute right-0 -translate-y-1/2" style="top: {{ $y($v) }}%">{{ $v >= 1000 ? round($v / 1000, 1).'k' : $v }}</span>
            @endfor
        </div>
        <div class="relative h-56 min-w-0 flex-1" @mouseleave="i = null">
            {{-- grid --}}
            @for ($v = 0; $v <= $nice; $v += $step)
                <div class="absolute inset-x-0 border-t {{ $v === 0 ? 'border-line-strong' : 'border-dashed border-line' }}" style="top: {{ $y($v) }}%"></div>
            @endfor
            {{-- page view bars --}}
            <div class="absolute inset-0 flex items-end">
                @foreach ($points as $idx => $p)
                    <div class="flex h-full min-w-0 flex-1 items-end justify-center">
                        <div class="a-bar w-[62%] max-w-10 rounded-t-[3px] transition-colors" :class="i === {{ $idx }} ? 'bg-lagoon-300' : 'bg-lagoon-200/70'"
                             style="height: {{ $p['views'] ? max(1.5, $p['views'] / $nice * 100) : 0 }}%; --i: {{ min($idx, 30) }}"></div>
                    </div>
                @endforeach
            </div>
            {{-- visitors line --}}
            <svg class="a-line absolute inset-0 h-full w-full overflow-visible" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                <defs><linearGradient id="an-fill" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="var(--color-lagoon-500)" stop-opacity=".18"/><stop offset="1" stop-color="var(--color-lagoon-500)" stop-opacity="0"/></linearGradient></defs>
                @if ($n > 1)<path d="{{ $area }}" fill="url(#an-fill)"/>@endif
                <polyline points="{{ $line }}" fill="none" stroke="var(--color-lagoon-600)" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
            </svg>
            {{-- booking markers + hover dot --}}
            @foreach ($points as $idx => $p)
                @if ($p['bookings'])
                    <span class="absolute bottom-0 size-2 -translate-x-1/2 translate-y-1/2 rounded-full bg-clay-500 ring-2 ring-white" style="left: {{ $p['x'] }}%"></span>
                @endif
            @endforeach
            <template x-if="i !== null">
                <span class="pointer-events-none absolute size-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-lagoon-600 shadow" :style="`left:${pts[i].x}%;top:${pts[i].y}%`"></span>
            </template>
            {{-- hover zones --}}
            <div class="absolute inset-0 flex">
                @foreach ($points as $idx => $p)
                    <div class="h-full flex-1" @mouseenter="i = {{ $idx }}" @touchstart.passive="i = {{ $idx }}"></div>
                @endforeach
            </div>
            {{-- tooltip --}}
            <div x-show="i !== null" x-cloak x-transition.opacity.duration.100ms
                 class="pointer-events-none absolute top-0 z-10 w-44 rounded-lg border border-line bg-white p-2.5 text-xs shadow-[var(--shadow-pop)]"
                 :style="i !== null && `left: clamp(0px, calc(${pts[i].x}% - 5.5rem), calc(100% - 11rem))`">
                <p class="font-semibold text-slate-900" x-text="i !== null && pts[i].long"></p>
                <dl class="mt-1.5 space-y-0.5 tabular-nums">
                    <div class="flex justify-between"><dt class="text-muted">Visitors</dt><dd class="font-medium text-slate-900" x-text="i !== null && pts[i].visitors"></dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Page views</dt><dd class="font-medium text-slate-900" x-text="i !== null && pts[i].views"></dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Booking requests</dt><dd class="font-medium text-slate-900" x-text="i !== null && pts[i].bookings"></dd></div>
                </dl>
            </div>
        </div>
    </div>
    {{-- x axis --}}
    <div class="ml-10 mt-2 flex text-[0.65rem] text-muted">
        @foreach ($points as $idx => $p)
            <span class="flex-1 text-center tabular-nums">{{ $idx % $labelEvery === 0 ? $p['label'] : '' }}</span>
        @endforeach
    </div>
</div>
