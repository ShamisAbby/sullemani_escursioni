@php
    $user = auth()->user();
    $counts = [
        'bookings' => $user->hasPermission('bookings') ? \App\Models\Booking::where('status', 'pending')->count() : 0,
        'inquiries' => $user->hasPermission('inquiries') ? \App\Models\Inquiry::where('status', 'new')->count() : 0,
        'reviews' => $user->hasPermission('reviews') ? \App\Models\Review::where('status', 'pending')->count() : 0,
        'emails' => $user->hasPermission('bookings') ? \App\Models\EmailLog::where('status', 'failed')->count() : 0,
    ];
    $attention = array_sum($counts);

    // [label, route, active pattern, permission, badge, icon]
    $nav = [
        ['', [
            ['Dashboard', 'admin.dashboard', 'admin.dashboard', null, null, 'grid'],
        ]],
        ['Activity', [
            ['Bookings', 'admin.bookings.index', 'admin.bookings.*', 'bookings', $counts['bookings'], 'ticket'],
            ['Inquiries', 'admin.inquiries.index', 'admin.inquiries.*', 'inquiries', $counts['inquiries'], 'inbox'],
            ['Reviews', 'admin.reviews.index', 'admin.reviews.*', 'reviews', $counts['reviews'], 'star'],
            ['Analytics', 'admin.analytics.index', 'admin.analytics.*', 'analytics', null, 'trend'],
            ['Email log', 'admin.emails.index', 'admin.emails.*', 'bookings', $counts['emails'], 'send'],
        ]],
        ['Catalogue', [
            ['Tours & excursions', 'admin.tours.index', 'admin.tours.*', 'tours', null, 'boat'],
            ['Categories', 'admin.categories.index', 'admin.categories.*', 'taxonomies', null, 'tag'],
            ['Destinations', 'admin.destinations.index', 'admin.destinations.*', 'taxonomies', null, 'map'],
            ['General FAQs', 'admin.faqs.index', 'admin.faqs.*', 'tours', null, 'help'],
        ]],
        ['Website', [
            ['Homepage', 'admin.home.index', 'admin.home.*', 'content', null, 'home'],
            ['Pages', 'admin.pages.index', 'admin.pages.*', 'content', null, 'file'],
            ['Menus', 'admin.menus.index', 'admin.menus.*', 'content', null, 'list'],
            ['Media library', 'admin.media.index', 'admin.media.index', 'media', null, 'image'],
            ['SEO & redirects', 'admin.seo.index', 'admin.seo.*', 'seo', null, 'search'],
        ]],
        ['System', [
            ['Settings', 'admin.settings.edit', 'admin.settings.*', 'super', null, 'gear'],
            ['Administrators', 'admin.users.index', 'admin.users.*', 'super', null, 'users'],
            ['Activity log', 'admin.activity.index', 'admin.activity.*', 'super', null, 'pulse'],
            ['Maintenance & backup', 'admin.maintenance.index', 'admin.maintenance.*', 'super', null, 'wrench'],
        ]],
    ];
    $can = fn ($perm) => $perm === null || ($perm === 'super' ? $user->isSuperAdmin() : $user->hasPermission($perm));
    $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Administration') · {{ \App\Support\Settings::get('company_name') }}</title>
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="h-full" x-data="{ nav: false }" x-init="$watch('nav', v => document.documentElement.classList.toggle('overflow-hidden', v)); window.matchMedia('(min-width: 1024px)').addEventListener('change', e => e.matches && (nav = false))" @keydown.escape.window="nav = false" @pageshow.window="nav = false" @keydown.window.slash="if (! ['INPUT','TEXTAREA','SELECT'].includes($event.target.tagName) && ! $event.target.isContentEditable) { $event.preventDefault(); $refs.search?.focus() }">
<div class="flex min-h-full">

    {{-- ================= Sidebar ================= --}}
    <button type="button" x-cloak x-show="nav" x-transition.opacity.duration.300ms class="fixed inset-0 z-40 block w-full cursor-pointer bg-slate-950/50 lg:hidden" style="background-color: rgb(2 6 23 / 0.5)" @click="nav = false" @touchend.prevent="nav = false" aria-label="Close menu" tabindex="-1"></button>
    <aside class="a-side fixed inset-y-0 left-0 z-50 flex w-[min(17rem,85vw)] -translate-x-full flex-col text-lagoon-100 transition-transform duration-300 ease-out lg:w-[17rem] lg:translate-x-0" :class="nav && 'translate-x-0'" aria-label="Admin navigation"
           x-data="{ sx: null, sy: null }"
           @touchstart.passive="sx = $event.touches[0].clientX; sy = $event.touches[0].clientY"
           @touchend.passive="if (sx !== null) { const dx = $event.changedTouches[0].clientX - sx, dy = $event.changedTouches[0].clientY - sy; if (dx < -60 && Math.abs(dx) > Math.abs(dy)) nav = false; } sx = null"
           @click="if ($event.target.closest('a')) nav = false">
        <div class="flex items-center">
        <a href="{{ route('admin.dashboard') }}" class="flex flex-1 items-center gap-3 px-5 pb-4 pt-5">
            <span class="flex size-10 items-center justify-center rounded-xl bg-white shadow-sm"><img src="{{ asset('images/logo-mark.png') }}" alt="" class="h-7"></span>
            <span class="leading-tight">
                <span class="block text-[0.95rem] font-semibold text-white">Sullemani</span>
                <span class="block text-xs text-lagoon-200/70">Escursioni · Admin</span>
            </span>
        </a>
        <button type="button" @click.stop="nav = false" class="mr-3 mt-1 inline-flex size-10 items-center justify-center rounded-full bg-white/[0.06] text-lagoon-100 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Close menu"><x-icon name="x" class="size-5" /></button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 pb-4">
            @foreach ($nav as [$group, $links])
                @php $visible = array_filter($links, fn ($l) => $can($l[3])); @endphp
                @if ($visible)
                    @if ($group)<p class="a-nav-group">{{ $group }}</p>@endif
                    <div class="space-y-0.5">
                        @foreach ($visible as [$label, $route, $pattern, $perm, $badge, $icon])
                            <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif class="a-nav-link">
                                <x-icon :name="$icon" />
                                <span class="flex-1">{{ $label }}</span>
                                @if ($badge)
                                    <span class="a-badge-pop min-w-5 rounded-full {{ $label === 'Email log' ? 'bg-rose-500' : 'bg-clay-500' }} px-1.5 text-center text-[0.7rem] font-semibold leading-5 text-white tabular-nums">{{ $badge }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </nav>

        <div class="border-t border-white/[0.07] p-3">
            <a href="{{ route('home') }}" target="_blank" class="a-nav-link">
                <x-icon name="external" />
                <span class="flex-1">Open website</span>
            </a>
        </div>
    </aside>

    {{-- ================= Main column ================= --}}
    <div class="flex min-w-0 flex-1 flex-col lg:pl-[17rem]">
        <header class="sticky top-0 z-30 border-b border-line bg-white lg:bg-white/85 lg:backdrop-blur lg:supports-[backdrop-filter]:bg-white/75">
            <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                <button type="button" class="a-btn a-btn-ghost -ml-2 px-2 lg:hidden" @click="nav = true" aria-label="Open menu">
                    <x-icon name="menu" class="size-6" />
                </button>
                <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-2 sm:hidden">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-lagoon-950"><img src="{{ asset('images/logo-mark-white.png') }}" alt="" class="h-5"></span>
                    <span class="truncate text-sm font-semibold text-slate-900">@yield('title', 'Admin')</span>
                </a>

                @if ($user->hasPermission('bookings'))
                    <form method="GET" action="{{ route('admin.bookings.index') }}" class="relative hidden max-w-md flex-1 sm:block" role="search">
                        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                        <input x-ref="search" type="search" name="q" value="{{ request()->routeIs('admin.bookings.index') ? request('q') : '' }}"
                               placeholder="Search bookings by reference, name, email…" class="a-input border-transparent bg-slate-100/80 pl-9 pr-10 hover:border-transparent focus:bg-white" aria-label="Search bookings">
                        <kbd class="pointer-events-none absolute right-3 top-1/2 hidden -translate-y-1/2 rounded border border-line bg-white px-1.5 text-[0.7rem] text-slate-400 md:block">/</kbd>
                    </form>
                @endif

                <div class="ml-auto flex items-center gap-1.5">
                    @if (\App\Http\Middleware\PublicMaintenanceMode::enabled())
                        <a href="{{ $user->isSuperAdmin() ? route('admin.maintenance.index') : route('home') }}" class="mr-1 inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 hover:bg-amber-100" title="Visitors currently see the maintenance page">
                            <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-amber-400 opacity-75 motion-reduce:hidden"></span><span class="relative inline-flex size-2 rounded-full bg-amber-500"></span></span>
                            <span class="hidden sm:inline">Maintenance mode on</span><span class="sm:hidden">Offline</span>
                        </a>
                    @endif
                    @if ($user->hasPermission('tours'))
                        <a href="{{ route('admin.tours.create') }}" class="a-btn a-btn-primary hidden md:inline-flex"><x-icon name="plus" class="size-4" /> New tour</a>
                    @endif

                    {{-- Notifications --}}
                    <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                        <button type="button" @click="open = !open" class="a-btn a-btn-ghost relative px-2.5" :aria-expanded="open" aria-label="Items that need attention">
                            <x-icon name="bell" class="size-5" />
                            @if ($attention)
                                <span class="absolute right-1.5 top-1.5 size-2 rounded-full bg-clay-500 ring-2 ring-white"></span>
                            @endif
                        </button>
                        <div x-cloak x-show="open" @click.outside="open = false"
                             x-transition:enter="transition duration-150 ease-out" x-transition:enter-start="opacity-0 -translate-y-1 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition duration-100 ease-in" x-transition:leave-end="opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-72 origin-top-right rounded-xl border border-line bg-white p-2 shadow-[var(--shadow-pop)]">
                            <p class="px-2.5 pb-2 pt-1.5 text-xs font-medium text-muted">Needs your attention</p>
                            @foreach ([
                                ['bookings', 'Pending bookings', route('admin.bookings.index', ['stato' => 'pending']), 'ticket'],
                                ['inquiries', 'New inquiries', route('admin.inquiries.index', ['stato' => 'new']), 'inbox'],
                                ['reviews', 'Reviews to moderate', route('admin.reviews.index'), 'star'],
                                ['emails', 'Failed emails', route('admin.emails.index', ['stato' => 'failed']), 'alert'],
                            ] as [$key, $label, $url, $icon])
                                @if ($user->hasPermission($key === 'emails' ? 'bookings' : $key))
                                    <a href="{{ $url }}" class="flex items-center gap-3 rounded-lg px-2.5 py-2 text-sm hover:bg-slate-50">
                                        <x-icon :name="$icon" class="size-4 text-slate-400" />
                                        <span class="flex-1 text-slate-700">{{ $label }}</span>
                                        <span class="tabular-nums {{ $counts[$key] ? 'font-semibold text-clay-600' : 'text-slate-400' }}">{{ $counts[$key] }}</span>
                                    </a>
                                @endif
                            @endforeach
                            @unless ($attention)
                                <p class="flex items-center gap-2 px-2.5 pb-2 pt-1 text-sm text-emerald-700"><x-icon name="check-circle" class="size-4" /> All caught up</p>
                            @endunless
                        </div>
                    </div>

                    {{-- User menu --}}
                    <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                        <button type="button" @click="open = !open" class="flex items-center gap-2.5 rounded-lg py-1 pl-1 pr-2 hover:bg-slate-100" :aria-expanded="open">
                            <x-admin.avatar :user="$user" />
                            <span class="hidden text-left leading-tight sm:block">
                                <span class="block text-sm font-medium text-slate-800">{{ $user->name }}</span>
                                <span class="block text-xs text-muted">{{ $user->roleLabel() }}</span>
                            </span>
                            <x-icon name="chevron-down" class="hidden size-4 text-slate-400 sm:block" />
                        </button>
                        <div x-cloak x-show="open" @click.outside="open = false"
                             x-transition:enter="transition duration-150 ease-out" x-transition:enter-start="opacity-0 -translate-y-1 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition duration-100 ease-in" x-transition:leave-end="opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-56 origin-top-right rounded-xl border border-line bg-white p-1.5 shadow-[var(--shadow-pop)]">
                            <div class="border-b border-line px-3 pb-2.5 pt-2">
                                <p class="truncate text-sm font-medium text-slate-800">{{ $user->name }}</p>
                                <p class="truncate text-xs text-muted">{{ $user->email }}</p>
                            </div>
                            <a href="{{ route('admin.profile.edit') }}" class="mt-1 flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"><x-icon name="user" class="size-4 text-slate-400" /> My profile</a>
                            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"><x-icon name="external" class="size-4 text-slate-400" /> Open website</a>
                            <form method="POST" action="{{ route('admin.logout') }}">
                                @csrf
                                <button data-no-spinner class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50"><x-icon name="logout" class="size-4" /> Log out</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main class="a-main mx-auto w-full max-w-[90rem] flex-1 px-4 pb-28 pt-5 sm:px-6 sm:py-7 lg:px-8 lg:pb-7">
            <div>
            @if (request()->filled('upload_too_large'))
                @php session()->now('error', 'The upload was too large for the server (limit '.e(request('upload_too_large')).' per upload), so nothing was saved. Please try again with fewer or smaller images.'); @endphp
            @endif
            @foreach (['success' => 'emerald', 'error' => 'rose', 'info' => 'sky'] as $key => $color)
                @if (session($key))
                    @php
                        $tone = ['emerald' => 'border-emerald-200 bg-emerald-50 text-emerald-800', 'rose' => 'border-rose-200 bg-rose-50 text-rose-800', 'sky' => 'border-sky-200 bg-sky-50 text-sky-800'][$color];
                        $flashIcon = ['emerald' => 'check-circle', 'rose' => 'alert', 'sky' => 'info'][$color];
                    @endphp
                    <div x-data="flash({{ $key === 'error' ? 'false' : 'true' }})" x-show="show"
                         x-transition:leave="transition duration-300 ease-in" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2"
                         class="a-flash mb-6 flex items-start gap-3 rounded-xl border px-4 py-3 text-sm {{ $tone }}" role="status">
                        <x-icon :name="$flashIcon" class="mt-px size-5 shrink-0" />
                        <span class="flex-1">{{ session($key) }}</span>
                        <button type="button" @click="show = false" class="shrink-0 rounded p-0.5 opacity-60 hover:opacity-100" aria-label="Dismiss"><x-icon name="x" class="size-4" /></button>
                        @if ($key !== 'error')<span class="a-flash-timer" aria-hidden="true"></span>@endif
                    </div>
                @endif
            @endforeach
            @if ($errors->any())
                <div class="a-flash mb-6 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                    <x-icon name="alert" class="mt-px size-5 shrink-0" />
                    <div>
                        <p class="font-semibold">Please check the highlighted fields:</p>
                        <ul class="mt-1 list-disc pl-5">@foreach (array_slice($errors->all(), 0, 8) as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                </div>
            @endif
            </div>

            @yield('content')
        </main>

        {{-- Mobile bottom navigation --}}
        @php
            $tabs = array_values(array_filter([
                ['Home', 'admin.dashboard', 'admin.dashboard', null, 'grid', 0],
                ['Bookings', 'admin.bookings.index', 'admin.bookings.*', 'bookings', 'ticket', $counts['bookings']],
                ['Inquiries', 'admin.inquiries.index', 'admin.inquiries.*', 'inquiries', 'inbox', $counts['inquiries']],
                ['Tours', 'admin.tours.index', 'admin.tours.*', 'tours', 'boat', 0],
            ], fn ($t) => $can($t[3])));
        @endphp
        <nav class="a-tabbar fixed inset-x-0 bottom-0 z-30 border-t border-line bg-white lg:hidden" aria-label="Quick navigation">
            <div class="mx-auto grid max-w-md" style="grid-template-columns: repeat({{ count($tabs) + 1 }}, minmax(0, 1fr))">
                @foreach ($tabs as [$label, $route, $pattern, $perm, $icon, $badge])
                    @php $active = request()->routeIs($pattern); @endphp
                    <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif class="relative flex flex-col items-center gap-0.5 py-2 text-[0.68rem] font-medium {{ $active ? 'text-lagoon-700' : 'text-slate-500' }}">
                        @if ($active)<span class="absolute inset-x-5 top-0 h-0.5 rounded-full bg-lagoon-600"></span>@endif
                        <span class="relative"><x-icon :name="$icon" class="size-[1.35rem]" />
                            @if ($badge)<span class="absolute -right-2 -top-1 min-w-4 rounded-full bg-clay-500 px-1 text-center text-[0.6rem] font-semibold leading-4 text-white">{{ $badge }}</span>@endif
                        </span>
                        {{ $label }}
                    </a>
                @endforeach
                <button type="button" @click="nav = !nav" :aria-expanded="nav" class="flex flex-col items-center gap-0.5 py-2 text-[0.68rem] font-medium" :class="nav ? 'text-lagoon-700' : 'text-slate-500'">
                    <x-icon name="menu" class="size-[1.35rem]" /> More
                </button>
            </div>
        </nav>
    </div>
</div>
</body>
</html>
