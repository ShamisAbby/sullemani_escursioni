{{-- KPI cards. Expects $summary and $keys (list of metric keys to show). --}}
@php
    $meta = [
        'visitors' => ['Visitors', 'users', 'Unique visitors per day'],
        'views' => ['Page views', 'file', null],
        'bookings' => ['Booking requests', 'ticket', null],
        'conversion' => ['Conversion rate', 'trend', 'Booking requests ÷ visitors'],
        'inquiries' => ['Messages', 'inbox', 'Contact & quote forms'],
        'confirmed' => ['Bookings confirmed', 'check-circle', 'Confirmed in this period'],
    ];
@endphp
<div class="a-stagger grid grid-cols-2 gap-3 {{ count($keys) > 4 ? 'lg:grid-cols-3 2xl:grid-cols-6' : 'lg:grid-cols-4' }}">
    @foreach ($keys as $key)
        @php [$label, $icon, $hint] = $meta[$key]; $m = $summary[$key]; $isPct = $key === 'conversion'; @endphp
        <div class="rounded-xl border border-line bg-white p-4">
            <p class="flex items-center gap-1.5 text-xs font-medium text-muted"><x-icon :name="$icon" class="size-3.5" /> {{ $label }}</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">
                @if ($m['value'] === null)
                    <span class="text-slate-300">–</span>
                @elseif ($isPct)
                    {{ number_format($m['value'], 1) }}<span class="text-base text-muted">%</span>
                @else
                    <span x-data="countUp({{ (int) $m['value'] }})" x-text="value.toLocaleString('en')">{{ number_format($m['value']) }}</span>
                @endif
            </p>
            <p class="mt-1.5 flex items-center gap-1.5 text-[0.7rem] text-muted">
                @if ($m['change'] !== null)
                    <span class="inline-flex items-center rounded-full px-1.5 py-0.5 font-semibold {{ $m['change'] > 0 ? 'bg-emerald-50 text-emerald-700' : ($m['change'] < 0 ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-600') }}">
                        {{ $m['change'] > 0 ? '↑' : ($m['change'] < 0 ? '↓' : '') }} {{ abs($m['change']) }}%
                    </span>
                    <span>vs previous</span>
                @elseif ($hint)
                    <span>{{ $hint }}</span>
                @else
                    <span>No earlier data to compare</span>
                @endif
            </p>
        </div>
    @endforeach
</div>
