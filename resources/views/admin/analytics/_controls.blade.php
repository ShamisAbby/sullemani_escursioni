{{-- Period selector. Expects $analytics (App\Support\Analytics), $route (route name) and optional $anchor. --}}
@php $anchor = isset($anchor) ? '#'.$anchor : ''; @endphp
<div class="flex min-w-0 max-w-full flex-wrap items-center gap-2" x-data="{ custom: {{ $analytics->period === 'custom' ? 'true' : 'false' }} }">
    <nav class="inline-flex max-w-full overflow-x-auto whitespace-nowrap rounded-lg border border-line bg-white p-0.5 text-[0.8125rem] font-medium shadow-xs [scrollbar-width:none]" aria-label="Period">
        @foreach (\App\Support\Analytics::PERIODS as $key => $label)
            @if ($key === 'custom')
                <button type="button" @click="custom = !custom" :aria-expanded="custom"
                        class="inline-flex items-center gap-1 rounded-md px-3 py-1.5 transition-colors {{ $analytics->period === 'custom' ? 'bg-lagoon-600 text-white' : 'text-slate-600 hover:bg-canvas hover:text-slate-900' }}">
                    <x-icon name="calendar" class="size-3.5" /> {{ $label }}
                </button>
            @else
                <a href="{{ route($route, ['periodo' => $key]).$anchor }}" @if ($analytics->period === $key) aria-current="true" @endif
                   class="rounded-md px-3 py-1.5 transition-colors {{ $analytics->period === $key ? 'bg-lagoon-600 text-white' : 'text-slate-600 hover:bg-canvas hover:text-slate-900' }}">{{ $label }}</a>
            @endif
        @endforeach
    </nav>
    <form method="GET" action="{{ route($route).$anchor }}" x-show="custom" x-transition.opacity.duration.200ms @if ($analytics->period !== 'custom') x-cloak @endif
          class="flex w-full flex-wrap items-center gap-2 text-[0.8125rem] sm:w-auto">
        <input type="hidden" name="periodo" value="custom">
        <label class="sr-only" for="an-from-{{ $route }}">From</label>
        <input id="an-from-{{ $route }}" type="date" name="dal" value="{{ $analytics->from->toDateString() }}" max="{{ today()->toDateString() }}" class="a-input w-auto py-1.5 text-[0.8125rem]">
        <span class="text-muted">to</span>
        <label class="sr-only" for="an-to-{{ $route }}">To</label>
        <input id="an-to-{{ $route }}" type="date" name="al" value="{{ $analytics->to->toDateString() }}" max="{{ today()->toDateString() }}" class="a-input w-auto py-1.5 text-[0.8125rem]">
        <button class="a-btn a-btn-primary a-btn-sm py-[0.4rem]">Apply</button>
    </form>
</div>
