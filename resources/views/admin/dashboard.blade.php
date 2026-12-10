@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
@php
    $user = auth()->user();
    $initialsOf = fn ($name) => collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '?';
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $tiles = [
        ['Requests to handle', $stats['pending_bookings'], route('admin.bookings.index', ['stato' => 'pending']), 'bookings', 'ticket', 'amber', 'Waiting for your decision'],
        ['Confirmed bookings', $stats['confirmed_bookings'], route('admin.bookings.index', ['stato' => 'confirmed']), 'bookings', 'check-circle', 'emerald', 'All time'],
        ['New messages', $stats['new_inquiries'], route('admin.inquiries.index', ['stato' => 'new']), 'inquiries', 'inbox', 'sky', 'Inquiries not yet opened'],
        ['Published tours', $stats['published'], route('admin.tours.index'), 'tours', 'map', 'lagoon', 'of '.$stats['tours'].' tours in total'],
    ];
    $tones = [
        'amber' => 'bg-amber-50 text-amber-600 ring-amber-100',
        'emerald' => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
        'sky' => 'bg-sky-50 text-sky-600 ring-sky-100',
        'lagoon' => 'bg-lagoon-50 text-lagoon-600 ring-lagoon-100',
    ];
    $chartMax = max(1, (int) $chart->max('count'));
    $chartTotal = (int) $chart->sum('count');
    $doneCount = collect($checklist)->filter(fn ($c) => $c[1])->count();
    $checkTotal = count($checklist);
@endphp

<x-admin.page-header title="Hello, {{ $user->name }}" :subtitle="$greeting.' — here is what is happening on the website today, '.now()->locale('en')->translatedFormat('l j F').'.'">
    <x-slot:actions>
        @if ($user->hasPermission('bookings'))
            <a href="{{ route('admin.bookings.index') }}" class="a-btn a-btn-secondary"><x-icon name="ticket" class="size-4" /> Bookings</a>
        @endif
        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="a-btn a-btn-primary"><x-icon name="external" class="size-4" /> View website</a>
    </x-slot:actions>
</x-admin.page-header>

{{-- Key figures --}}
<div class="a-stagger grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
    @foreach ($tiles as [$label, $value, $url, $perm, $icon, $tone, $hint])
        @if ($user->hasPermission($perm))
            <a href="{{ $url }}" class="a-card group block p-4 hover:border-lagoon-200 sm:p-5">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-[0.8125rem] font-medium text-muted">{{ $label }}</p>
                    <span class="inline-flex size-9 items-center justify-center rounded-lg ring-1 {{ $tones[$tone] }}"><x-icon :name="$icon" class="size-[1.1rem]" /></span>
                </div>
                <p class="mt-2 text-[1.6rem] font-semibold sm:text-[2rem] leading-none tracking-tight text-slate-900 tabular-nums" x-data="countUp({{ (int) $value }})" x-text="value">{{ $value }}</p>
                <p class="mt-3 hidden items-center justify-between text-xs text-muted sm:flex">
                    <span>{{ $hint }}</span>
                    <x-icon name="arrow-right" class="size-3.5 -translate-x-1 opacity-0 transition duration-200 group-hover:translate-x-0 group-hover:opacity-100" />
                </p>
            </a>
        @endif
    @endforeach
</div>

{{-- Alerts that need someone to act --}}
@php
    $alerts = array_filter([
        $user->hasPermission('reviews') && $stats['pending_reviews'] ? [$stats['pending_reviews'].' '.\Illuminate\Support\Str::plural('review', $stats['pending_reviews']).' waiting for moderation', route('admin.reviews.index'), 'star', 'amber'] : null,
        $user->isSuperAdmin() && $stats['failed_emails'] ? [$stats['failed_emails'].' '.\Illuminate\Support\Str::plural('email', $stats['failed_emails']).' could not be sent', route('admin.emails.index', ['stato' => 'failed']), 'alert', 'rose'] : null,
    ]);
@endphp
@if ($alerts)
    <div class="mt-4 flex flex-col gap-2 sm:flex-row">
        @foreach ($alerts as [$text, $url, $icon, $tone])
            <a href="{{ $url }}" class="flex flex-1 items-center gap-3 rounded-xl border px-4 py-3 text-sm font-medium transition-colors {{ $tone === 'rose' ? 'border-rose-200 bg-rose-50 text-rose-800 hover:bg-rose-100/70' : 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100/70' }}">
                <x-icon :name="$icon" class="size-4 shrink-0" /><span class="flex-1">{{ $text }}</span><x-icon name="arrow-right" class="size-4 shrink-0" />
            </a>
        @endforeach
    </div>
@endif


@if ($analytics)
    <section id="analytics" class="a-card mt-6 scroll-mt-20">
        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="a-section-title">Website analytics</h2>
                <p class="text-xs text-muted">{{ $analytics->label() }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @include('admin.analytics._controls', ['analytics' => $analytics, 'route' => 'admin.dashboard', 'anchor' => 'analytics'])
                <a href="{{ route('admin.analytics.index', $analytics->query()) }}" class="a-link inline-flex items-center gap-1 text-sm">Full report <x-icon name="arrow-right" class="size-3.5" /></a>
            </div>
        </div>
        <div class="space-y-6 p-5 sm:p-6">
            @include('admin.analytics._kpis', ['summary' => $analyticsSummary, 'keys' => ['visitors', 'views', 'bookings', 'conversion']])
            @include('admin.analytics._chart', ['series' => $analyticsSeries, 'granularity' => $analytics->granularity])
        </div>
    </section>

    @include('admin.analytics._locations', ['locations' => $analyticsLocations, 'analytics' => $analytics, 'summary' => $analyticsSummary])
@endif

<div class="mt-6 grid grid-cols-[minmax(0,1fr)] gap-6 xl:grid-cols-3">
    {{-- Left column --}}
    <div class="min-w-0 space-y-6 xl:col-span-2">
        @if ($user->hasPermission('bookings'))
            {{-- Needs action --}}
            <section class="a-card">
                <div class="a-card-head">
                    <div>
                        <h2 class="a-section-title">Needs your decision</h2>
                        <p class="text-xs text-muted">Booking requests waiting to be confirmed or declined, oldest first.</p>
                    </div>
                    <a href="{{ route('admin.bookings.index', ['stato' => 'pending']) }}" class="a-link shrink-0 text-sm">View all</a>
                </div>
                @if ($needsAction->isEmpty())
                    <div class="flex flex-col items-center px-6 py-10 text-center">
                        <span class="inline-flex size-11 items-center justify-center rounded-full bg-emerald-50 text-emerald-600"><x-icon name="check-circle" class="size-5" /></span>
                        <p class="mt-3 text-sm font-medium text-slate-800">You're all caught up</p>
                        <p class="text-xs text-muted">New booking requests will appear here.</p>
                    </div>
                @else
                    <ul class="divide-y divide-line/70">
                        @foreach ($needsAction as $b)
                            <li>
                                <a href="{{ route('admin.bookings.show', $b) }}" class="flex items-center gap-4 px-5 py-3.5 transition-colors hover:bg-lagoon-50/40 sm:px-6">
                                    <span class="a-avatar">{{ $initialsOf($b->full_name) }}</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-slate-900">{{ $b->full_name }} <span class="font-normal text-muted">· {{ $b->reference }}</span></p>
                                        <p class="truncate text-xs text-muted">{{ $b->tour_title }}</p>
                                    </div>
                                    <div class="hidden text-right sm:block">
                                        <p class="text-sm tabular-nums text-slate-700">{{ $b->travel_date->format('d M Y') }}</p>
                                        <p class="text-xs text-muted">{{ $b->participants() }} {{ \Illuminate\Support\Str::plural('guest', $b->participants()) }}</p>
                                    </div>
                                    <div class="flex w-28 shrink-0 flex-col items-end gap-1">
                                        <x-admin.badge :color="$b->status->badge()">{{ $b->status->label() }}</x-admin.badge>
                                        <span class="text-[0.7rem] {{ $b->created_at->lt(now()->subDay()) ? 'font-medium text-rose-600' : 'text-muted' }}">{{ $b->created_at->diffForHumans(short: true) }}</span>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <div class="grid grid-cols-[minmax(0,1fr)] gap-6 {{ $analytics ? '' : 'lg:grid-cols-2' }}">
                {{-- Requests chart (the analytics section above replaces it when available) --}}
                @unless ($analytics)
                <section class="a-card a-card-pad">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="a-section-title">Booking requests</h2>
                            <p class="text-xs text-muted">Last 14 days</p>
                        </div>
                        <p class="text-2xl font-semibold tabular-nums text-slate-900">{{ $chartTotal }}</p>
                    </div>
                    <div class="mt-5 flex h-32 items-end gap-1.5" role="img" aria-label="{{ $chartTotal }} booking requests in the last 14 days">
                        @foreach ($chart as $i => $day)
                            <div class="group relative flex h-full flex-1 items-end">
                                <div class="a-bar w-full rounded-t-[3px] {{ $day['count'] ? 'bg-lagoon-500 group-hover:bg-lagoon-600' : 'bg-line' }}"
                                     style="height: {{ $day['count'] ? max(8, round($day['count'] / $chartMax * 100)) : 4 }}%; --i: {{ $i }}"></div>
                                <span class="pointer-events-none absolute -top-7 left-1/2 z-10 -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-1.5 py-0.5 text-[0.65rem] text-white opacity-0 transition-opacity group-hover:opacity-100">{{ $day['date']->format('d M') }} · {{ $day['count'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-2 flex justify-between text-[0.7rem] text-muted">
                        <span>{{ $chart->first()['date']->format('d M') }}</span><span>Today</span>
                    </div>
                </section>
                @endunless

                {{-- Upcoming trips --}}
                <section class="a-card">
                    <div class="a-card-head">
                        <div>
                            <h2 class="a-section-title">Upcoming trips</h2>
                            <p class="text-xs text-muted">Confirmed, next 14 days</p>
                        </div>
                        <a href="{{ route('admin.bookings.index', ['stato' => 'confirmed']) }}" class="a-link shrink-0 text-sm">All</a>
                    </div>
                    @forelse ($upcoming as $b)
                        @php $d = $b->effectiveDate(); @endphp
                        <a href="{{ route('admin.bookings.show', $b) }}" class="flex items-center gap-3.5 border-b border-line/70 px-5 py-3 transition-colors last:border-0 hover:bg-lagoon-50/40 sm:px-6">
                            <span class="flex w-11 shrink-0 flex-col items-center rounded-lg border border-line bg-canvas py-1 leading-none">
                                <span class="text-[0.6rem] font-semibold uppercase text-clay-600">{{ $d->format('M') }}</span>
                                <span class="mt-0.5 text-base font-semibold tabular-nums text-slate-900">{{ $d->format('d') }}</span>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-slate-900">{{ $b->tour_title }}</p>
                                <p class="truncate text-xs text-muted">{{ $b->full_name }} · {{ $b->participants() }} {{ \Illuminate\Support\Str::plural('guest', $b->participants()) }}</p>
                            </div>
                            <span class="text-xs text-muted">{{ $d->isToday() ? 'Today' : ($d->isTomorrow() ? 'Tomorrow' : 'in '.(int) today()->diffInDays($d).'d') }}</span>
                        </a>
                    @empty
                        <div class="flex flex-col items-center px-6 py-10 text-center">
                            <span class="inline-flex size-11 items-center justify-center rounded-full bg-canvas text-muted"><x-icon name="calendar" class="size-5" /></span>
                            <p class="mt-3 text-sm text-muted">No confirmed trips in the next two weeks.</p>
                        </div>
                    @endforelse
                </section>
            </div>
        @endif

        @if ($user->hasPermission('inquiries'))
            <section class="a-card">
                <div class="a-card-head">
                    <div>
                        <h2 class="a-section-title">Latest messages</h2>
                        <p class="text-xs text-muted">Quote requests and contact form messages</p>
                    </div>
                    <a href="{{ route('admin.inquiries.index') }}" class="a-link shrink-0 text-sm">View all</a>
                </div>
                <ul class="divide-y divide-line/70">
                    @forelse ($latestInquiries as $q)
                        <li>
                            <a href="{{ route('admin.inquiries.show', $q) }}" class="flex items-start gap-4 px-5 py-3.5 transition-colors hover:bg-lagoon-50/40 sm:px-6">
                                <span class="a-avatar bg-sky-50 text-sky-700">{{ $initialsOf($q->name) }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="flex items-center gap-2 text-sm font-medium text-slate-900"><span class="truncate">{{ $q->name }}</span> @if ($q->tour)<span class="truncate font-normal text-muted">· {{ $q->tour->title }}</span>@endif</p>
                                    <p class="mt-0.5 line-clamp-1 text-xs text-muted">{{ $q->message }}</p>
                                </div>
                                <div class="flex shrink-0 flex-col items-end gap-1">
                                    <x-admin.badge :color="$q->status->badge()">{{ $q->status->label() }}</x-admin.badge>
                                    <span class="text-[0.7rem] text-muted">{{ $q->created_at->diffForHumans(short: true) }}</span>
                                </div>
                            </a>
                        </li>
                    @empty
                        <li class="px-6 py-10 text-center text-sm text-muted">No messages yet.</li>
                    @endforelse
                </ul>
            </section>
        @endif
    </div>

    {{-- Right column --}}
    <div class="min-w-0 space-y-6">
        @if ($user->isSuperAdmin() && $checkTotal)
            <section class="a-card a-card-pad">
                <div class="flex items-center justify-between">
                    <h2 class="a-section-title">Launch checklist</h2>
                    <span class="text-xs font-medium tabular-nums text-muted">{{ $doneCount }}/{{ $checkTotal }} done</span>
                </div>
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-line">
                    <div class="a-progress h-full rounded-full {{ $doneCount === $checkTotal ? 'bg-emerald-500' : 'bg-clay-500' }}" style="width: {{ round($doneCount / $checkTotal * 100) }}%"></div>
                </div>
                <ul class="mt-4 space-y-1">
                    @foreach ($checklist as [$label, $done, $url, $hint])
                        <li>
                            <a href="{{ $url }}" class="-mx-2 flex items-start gap-3 rounded-lg px-2 py-2 transition-colors hover:bg-canvas">
                                @if ($done)
                                    <span class="mt-0.5 inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white"><x-icon name="check" class="size-3" /></span>
                                @else
                                    <span class="mt-0.5 inline-flex size-5 shrink-0 rounded-full border-2 border-dashed border-clay-400"></span>
                                @endif
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm {{ $done ? 'text-muted line-through decoration-slate-300' : 'font-medium text-slate-800' }}">{{ $label }}</span>
                                    @unless ($done)<span class="block text-xs text-muted">{{ $hint }}</span>@endunless
                                </span>
                                @unless ($done)<x-icon name="chevron-right" class="mt-0.5 size-4 shrink-0 text-slate-400" />@endunless
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($notify)
            <section class="a-card a-card-pad">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="a-section-title flex items-center gap-2"><x-icon name="bell" class="size-4 text-lagoon-600" /> Email notifications</h2>
                    @if ($notify['mine'])<x-admin.badge color="emerald">You're subscribed</x-admin.badge>@endif
                </div>
                <dl class="mt-4 space-y-3 text-sm">
                    @foreach (['bookings' => ['New bookings', 'ticket'], 'inquiries' => ['Inquiries & quotes', 'inbox']] as $key => [$label, $icon])
                        @if (auth()->user()->hasPermission($key))
                            <div>
                                <dt class="flex items-center gap-1.5 text-xs font-medium text-muted"><x-icon :name="$icon" class="size-3.5" /> {{ $label }}</dt>
                                <dd class="mt-1">
                                    @forelse ($notify[$key] as $address)
                                        <span class="mb-1 mr-1 inline-flex max-w-full items-center rounded-full bg-canvas px-2.5 py-1 text-xs text-slate-700 ring-1 ring-line"><span class="truncate">{{ $address }}</span></span>
                                    @empty
                                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-rose-600"><x-icon name="alert" class="size-3.5" /> Nobody receives them yet</span>
                                    @endforelse
                                </dd>
                            </div>
                        @endif
                    @endforeach
                </dl>
                @if ($notify['fallback'] && ($notify['bookings'] || $notify['inquiries']))
                    <p class="mt-3 text-xs text-muted">Using the company email from Settings until someone subscribes.</p>
                @endif
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('admin.profile.edit') }}#notifiche" class="a-btn a-btn-secondary a-btn-sm">{{ $notify['mine'] ? 'Change my notifications' : 'Send them to me' }}</a>
                    @if (auth()->user()->isSuperAdmin())
                        <a href="{{ route('admin.settings.edit', 'contatti') }}" class="a-btn a-btn-ghost a-btn-sm">Shared addresses</a>
                    @endif
                </div>
            </section>
        @endif

        <section class="a-card a-card-pad">
            <h2 class="a-section-title">Quick actions</h2>
            <div class="mt-3 grid grid-cols-2 gap-2">
                @foreach ([
                    ['New tour', 'admin.tours.create', 'tours', 'plus'],
                    ['Upload photos', 'admin.media.index', 'media', 'image'],
                    ['Homepage', 'admin.home.index', 'content', 'home'],
                    ['Settings', 'admin.settings.edit', 'super', 'gear'],
                ] as [$label, $routeName, $perm, $icon])
                    @if ($perm === 'super' ? $user->isSuperAdmin() : $user->hasPermission($perm))
                        <a href="{{ route($routeName) }}" class="flex flex-col gap-2 rounded-lg border border-line p-3 text-sm font-medium text-slate-700 transition hover:-translate-y-0.5 hover:border-lagoon-200 hover:bg-lagoon-50/40 hover:text-lagoon-800">
                            <x-icon :name="$icon" class="size-[1.1rem] text-lagoon-600" />{{ $label }}
                        </a>
                    @endif
                @endforeach
            </div>
        </section>

        @if ($user->isSuperAdmin())
            <section class="a-card">
                <div class="a-card-head">
                    <h2 class="a-section-title">Recent activity</h2>
                    <a href="{{ route('admin.activity.index') }}" class="a-link text-sm">Full log</a>
                </div>
                <ol class="a-card-pad space-y-0">
                    @forelse ($recentActivity as $log)
                        <li class="relative flex gap-3 pb-4 last:pb-0">
                            @unless ($loop->last)<span class="absolute left-[0.3125rem] top-4 h-full w-px bg-line" aria-hidden="true"></span>@endunless
                            <span class="relative mt-1.5 size-2.5 shrink-0 rounded-full border-2 border-white bg-lagoon-500 ring-1 ring-lagoon-200"></span>
                            <div class="min-w-0">
                                <p class="text-sm leading-snug text-slate-800">{{ $log->description }}</p>
                                <p class="mt-0.5 text-xs text-muted">{{ $log->user?->name ?? 'System / visitor' }} · {{ $log->created_at->diffForHumans() }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="py-4 text-center text-sm text-muted">No activity recorded yet.</li>
                    @endforelse
                </ol>
            </section>
        @endif
    </div>
</div>
@endsection
