<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Inquiry;
use App\Models\PageView;
use App\Models\Tour;
use App\Support\Geo\GeoIp;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Website statistics for a chosen period (today, 7 days, 30 days, 12 months or a custom range).
 *
 * "Visitors" are counted once per device per day (the anonymous visitor id changes daily),
 * so the visitors of a longer period are the sum of the daily visitors.
 */
class Analytics
{
    public const PERIODS = [
        'today' => 'Today',
        'week' => '7 days',
        'month' => '30 days',
        'year' => '12 months',
        'custom' => 'Custom',
    ];

    public const MAX_CUSTOM_DAYS = 731;

    public string $period;

    public CarbonImmutable $from;

    public CarbonImmutable $to;

    /** hour | day | week | month */
    public string $granularity;

    public function __construct(string $period = 'week', ?string $from = null, ?string $to = null)
    {
        $today = CarbonImmutable::today();
        $this->period = array_key_exists($period, self::PERIODS) ? $period : 'week';

        [$this->from, $this->to] = match ($this->period) {
            'today' => [$today, $today],
            'month' => [$today->subDays(29), $today],
            'year' => [$today->subMonths(11)->startOfMonth(), $today],
            'custom' => $this->customRange($from, $to, $today),
            default => [$today->subDays(6), $today],
        };

        $days = $this->days();
        $this->granularity = match (true) {
            $days === 1 => 'hour',
            $this->period === 'year' || $days > 366 => 'month',
            $days > 62 => 'week',
            default => 'day',
        };
    }

    public static function fromRequest(Request $request, string $default = 'week'): self
    {
        return new self((string) $request->query('periodo', $default), $request->query('dal'), $request->query('al'));
    }

    protected function customRange(?string $from, ?string $to, CarbonImmutable $today): array
    {
        $parse = function (?string $value) {
            try {
                return $value && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? CarbonImmutable::createFromFormat('!Y-m-d', $value) : null;
            } catch (\Throwable) {
                return null;
            }
        };

        $end = $parse($to) ?? $today;
        $start = $parse($from) ?? $end->subDays(29);

        if ($end->gt($today)) {
            $end = $today;
        }
        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }
        if ($start->diffInDays($end) >= self::MAX_CUSTOM_DAYS) {
            $start = $end->subDays(self::MAX_CUSTOM_DAYS - 1);
        }

        return [$start, $end];
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }

    /** The period of the same length immediately before, used for the +/- % comparison. */
    public function previous(): array
    {
        if ($this->period === 'year') {
            return [$this->from->subMonths(12), $this->from->subDay()];
        }

        return [$this->from->subDays($this->days()), $this->from->subDay()];
    }

    public function label(): string
    {
        if ($this->from->equalTo($this->to)) {
            return $this->from->isToday() ? 'Today, '.$this->from->format('j M Y') : $this->from->format('l j M Y');
        }

        return $this->from->format($this->from->year === $this->to->year ? 'j M' : 'j M Y').' – '.$this->to->format('j M Y');
    }

    public function query(array $extra = []): array
    {
        $params = ['periodo' => $this->period];
        if ($this->period === 'custom') {
            $params += ['dal' => $this->from->toDateString(), 'al' => $this->to->toDateString()];
        }

        return array_merge($params, $extra);
    }

    /* ------------------------------------------------------------------ */

    protected function views(?CarbonImmutable $from = null, ?CarbonImmutable $to = null)
    {
        return PageView::query()->whereBetween('viewed_on', [($from ?? $this->from)->toDateString(), ($to ?? $this->to)->toDateString()]);
    }

    /** Visitors (daily unique) and page views per day in a range. */
    protected function daily(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return $this->views($from, $to)
            ->selectRaw('viewed_on, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as visitors')
            ->groupBy('viewed_on')->get()
            ->keyBy(fn ($r) => substr((string) $r->viewed_on, 0, 10));
    }

    protected function totals(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $daily = $this->daily($from, $to);
        $start = $from->startOfDay();
        $end = $to->endOfDay();

        $visitors = (int) $daily->sum('visitors');
        $bookings = Booking::whereBetween('created_at', [$start, $end])->count();

        return [
            'visitors' => $visitors,
            'views' => (int) $daily->sum('views'),
            'bookings' => $bookings,
            'confirmed' => Booking::whereBetween('confirmed_at', [$start, $end])->whereNotIn('status', [BookingStatus::Rejected->value, BookingStatus::Cancelled->value])->count(),
            'inquiries' => Inquiry::whereBetween('created_at', [$start, $end])->count(),
            'conversion' => $visitors > 0 ? round($bookings / $visitors * 100, 1) : null,
        ];
    }

    /** Key figures for the period, each with the change vs the previous period. */
    public function summary(): array
    {
        $now = $this->totals($this->from, $this->to);
        [$pFrom, $pTo] = $this->previous();
        $before = $this->totals($pFrom, $pTo);

        $out = [];
        foreach ($now as $key => $value) {
            $prev = $before[$key];
            $out[$key] = [
                'value' => $value,
                'previous' => $prev,
                'change' => ($value === null || $prev === null || $prev == 0) ? null : round(($value - $prev) / $prev * 100),
            ];
        }
        $out['views_per_visitor'] = $now['visitors'] ? round($now['views'] / $now['visitors'], 1) : null;

        return $out;
    }

    /** Points for the chart: [label, long label, visitors, views, bookings]. */
    public function series(): Collection
    {
        $bookingsPerDay = Booking::whereBetween('created_at', [$this->from->startOfDay(), $this->to->endOfDay()])
            ->get(['created_at'])->groupBy(fn ($b) => $this->granularity === 'hour' ? (int) $b->created_at->hour : $b->created_at->toDateString())
            ->map->count();

        if ($this->granularity === 'hour') {
            $hours = $this->views()->selectRaw('hour, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as visitors')->groupBy('hour')->get()->keyBy('hour');

            return collect(range(0, 23))->map(fn ($h) => [
                'label' => sprintf('%02d', $h),
                'long' => sprintf('%02d:00 – %02d:59', $h, $h),
                'visitors' => (int) ($hours[$h]->visitors ?? 0),
                'views' => (int) ($hours[$h]->views ?? 0),
                'bookings' => (int) ($bookingsPerDay[$h] ?? 0),
            ]);
        }

        $daily = $this->daily($this->from, $this->to);
        $points = collect();

        foreach (CarbonPeriod::create($this->from, $this->to) as $day) {
            $key = match ($this->granularity) {
                'week' => $day->copy()->startOfWeek()->toDateString(),
                'month' => $day->format('Y-m'),
                default => $day->toDateString(),
            };

            if (! $points->has($key)) {
                $points[$key] = match ($this->granularity) {
                    'week' => ['label' => $day->copy()->startOfWeek()->format('j M'), 'long' => 'Week of '.$day->copy()->startOfWeek()->format('j M Y')],
                    'month' => ['label' => $day->format('M'), 'long' => $day->format('F Y')],
                    default => ['label' => $day->format('j'), 'long' => $day->format('D j M Y')],
                } + ['visitors' => 0, 'views' => 0, 'bookings' => 0];
            }

            $d = $day->toDateString();
            $p = $points[$key];
            $p['visitors'] += (int) ($daily[$d]->visitors ?? 0);
            $p['views'] += (int) ($daily[$d]->views ?? 0);
            $p['bookings'] += (int) ($bookingsPerDay[$d] ?? 0);
            $points[$key] = $p;
        }

        return $points->values();
    }

    /** Most viewed pages. */
    public function topPages(int $limit = 8): Collection
    {
        return $this->views()
            ->selectRaw('path, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as visitors')
            ->groupBy('path')->orderByDesc('views')->limit($limit)->get();
    }

    /** Most viewed tours, with the booking requests they received in the same period. */
    public function topTours(int $limit = 8): Collection
    {
        $rows = $this->views()->whereNotNull('tour_id')
            ->selectRaw('tour_id, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as visitors')
            ->groupBy('tour_id')->orderByDesc('views')->limit($limit)->get();

        $tours = Tour::withTrashed()->whereIn('id', $rows->pluck('tour_id'))->get(['id', 'title', 'slug'])->keyBy('id');
        $bookings = Booking::whereIn('tour_id', $rows->pluck('tour_id'))
            ->whereBetween('created_at', [$this->from->startOfDay(), $this->to->endOfDay()])
            ->selectRaw('tour_id, COUNT(*) as c')->groupBy('tour_id')->pluck('c', 'tour_id');

        return $rows->map(fn ($r) => (object) [
            'tour' => $tours[$r->tour_id] ?? null,
            'views' => (int) $r->views,
            'visitors' => (int) $r->visitors,
            'bookings' => (int) ($bookings[$r->tour_id] ?? 0),
        ])->filter(fn ($r) => $r->tour)->values();
    }

    /** Where visitors came from (counted on the first page of each visit). */
    public function sources(int $limit = 8): Collection
    {
        return $this->views()->whereNotNull('source')
            ->selectRaw('source as name, COUNT(DISTINCT visitor_hash) as visitors')
            ->groupBy('source')->orderByDesc('visitors')->limit($limit)->get();
    }

    public function devices(): Collection
    {
        $rows = $this->views()->selectRaw('device as name, COUNT(DISTINCT visitor_hash) as visitors')->groupBy('device')->pluck('visitors', 'name');

        return collect(['mobile' => 'Mobile', 'desktop' => 'Desktop', 'tablet' => 'Tablet'])
            ->map(fn ($label, $key) => (object) ['key' => $key, 'name' => $label, 'visitors' => (int) ($rows[$key] ?? 0)])->values();
    }

    public function languages(int $limit = 6): Collection
    {
        $names = ['it' => 'Italian', 'en' => 'English', 'de' => 'German', 'fr' => 'French', 'es' => 'Spanish', 'sw' => 'Swahili', 'pt' => 'Portuguese', 'nl' => 'Dutch', 'pl' => 'Polish', 'ru' => 'Russian', 'zh' => 'Chinese', 'ar' => 'Arabic'];

        return $this->views()->whereNotNull('lang')
            ->selectRaw('lang, COUNT(DISTINCT visitor_hash) as visitors')
            ->groupBy('lang')->orderByDesc('visitors')->limit($limit)->get()
            ->map(fn ($r) => (object) ['name' => $names[$r->lang] ?? strtoupper($r->lang), 'visitors' => (int) $r->visitors]);
    }

    /**
     * Visitors per country (with the city most of them came from, for the map),
     * plus how many visitors have no known location.
     */
    public function locations(int $limit = 8): array
    {
        $total = (int) $this->views()->distinct()->count('visitor_hash');

        if (! PageView::hasLocationColumns()) {
            // Database not migrated yet: show the card empty instead of failing
            return ['total' => $total, 'unknown' => $total, 'countries' => collect(), 'needs_migration' => true];
        }

        $countries = $this->views()->whereNotNull('country')
            ->selectRaw('country, COUNT(DISTINCT visitor_hash) as visitors')
            ->groupBy('country')->orderByDesc('visitors')->orderBy('country')->limit($limit)->get();

        $cities = $this->views()->whereIn('country', $countries->pluck('country'))->whereNotNull('city')
            ->selectRaw('country, city, COUNT(DISTINCT visitor_hash) as visitors, AVG(latitude) as lat, AVG(longitude) as lon')
            ->groupBy('country', 'city')->orderByDesc('visitors')->get()
            ->groupBy('country')->map->first();

        $located = (int) $this->views()->whereNotNull('country')->distinct()->count('visitor_hash');

        return [
            'needs_migration' => false,
            'total' => $total,
            'unknown' => max(0, $total - $located),
            'countries' => $countries->map(function ($row) use ($cities, $total) {
                $city = $cities[$row->country] ?? null;

                return (object) [
                    'code' => strtolower($row->country),
                    'name' => GeoIp::countryName($row->country),
                    'city' => $city?->city,
                    'lat' => $city && $city->lat !== null ? round((float) $city->lat, 3) : null,
                    'lon' => $city && $city->lon !== null ? round((float) $city->lon, 3) : null,
                    'visitors' => (int) $row->visitors,
                    'share' => $total ? round($row->visitors / $total * 100, 1) : 0,
                ];
            })->values(),
        ];
    }

    /** Visitors seen in the last 5 minutes. */
    public static function liveVisitors(): int
    {
        return PageView::where('created_at', '>=', now()->subMinutes(5))->distinct()->count('visitor_hash');
    }

    public static function hasData(): bool
    {
        return PageView::query()->exists();
    }
}
