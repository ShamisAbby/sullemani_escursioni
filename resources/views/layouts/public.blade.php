@php
    /** @var \App\Support\Seo $seo */
    $seo ??= \App\Support\Seo::make();
    $whatsappUrl = \App\Support\Settings::whatsappUrl();
    $headerMenu = $menus['header'] ?? collect();
@endphp
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seo->fullTitle() }}</title>
    <meta name="description" content="{{ $seo->metaDescription() }}">
    <meta name="robots" content="{{ app()->environment('production') ? $seo->robots : 'noindex,nofollow' }}">
    <link rel="canonical" href="{{ $seo->canonicalUrl() }}">
    <meta name="theme-color" content="#2d737a">

    <meta property="og:locale" content="it_IT">
    <meta property="og:type" content="{{ $seo->type === 'product' ? 'website' : $seo->type }}">
    <meta property="og:site_name" content="{{ $site['company_name'] }}">
    <meta property="og:title" content="{{ $seo->title }}">
    <meta property="og:description" content="{{ $seo->metaDescription() }}">
    <meta property="og:url" content="{{ $seo->canonicalUrl() }}">
    @if ($seo->imageUrl())
        <meta property="og:image" content="{{ $seo->imageUrl() }}">
        <meta name="twitter:image" content="{{ $seo->imageUrl() }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seo->title }}">
    <meta name="twitter:description" content="{{ $seo->metaDescription() }}">

    @if (! empty($site['google_site_verification']))
        <meta name="google-site-verification" content="{{ $site['google_site_verification'] }}">
    @endif

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @foreach (array_filter([...$seo->schemas, $seo->breadcrumbSchema()]) as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endforeach
    @stack('head')
</head>
<body class="flex min-h-screen flex-col">
@if (\App\Http\Middleware\PublicMaintenanceMode::enabled() && auth()->user()?->is_active)
    <div class="relative z-50 bg-amber-400 px-4 py-1.5 text-center text-xs font-semibold text-amber-950" lang="en">Maintenance mode is ON — visitors see the “back soon” page. You can see the site because you are logged in. @if (auth()->user()->isSuperAdmin())<a href="{{ route('admin.maintenance.index') }}" class="underline">Turn it off</a>@endif</div>
@endif
<a href="#contenuto" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-white focus:px-4 focus:py-2">Vai al contenuto</a>

@if (! empty($preview))
    <div class="bg-clay-600 px-4 py-2 text-center text-sm text-white">Admin preview — status: {{ $tour->status->label() }}. <a href="{{ route('admin.tours.edit', $tour) }}" class="underline">Back to editing</a></div>
@endif

<header x-data class="site-header sticky top-0 z-40 border-b border-mist/80 bg-white lg:bg-white/95 lg:backdrop-blur lg:supports-[backdrop-filter]:bg-white/85">
    <div class="header-bar container-site flex h-[4.5rem] items-center justify-between gap-3 sm:gap-6">
        <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-2.5 sm:shrink-0 sm:gap-3" aria-label="{{ $site['company_name'] }} – Home">
            <img src="{{ asset('images/logo-mark.png') }}" alt="" width="52" height="42" class="h-10 w-auto shrink-0 sm:h-11">
            <span class="min-w-0 leading-tight">
                <span class="block truncate font-display text-[1.05rem] text-lagoon-800">Sullemani<span class="hidden sm:inline"> Escursioni</span></span>
                <span class="block truncate text-xs tracking-wide text-stone"><span class="sm:hidden">Escursioni · </span>Zanzibar<span class="hidden sm:inline"> · Tanzania</span></span>
            </span>
        </a>

        <nav class="hidden items-center gap-1 lg:flex" aria-label="Menu principale">
            @foreach ($headerMenu as $item)
                @if ($megaCategories->isNotEmpty() && rtrim($item->href(), '/') === rtrim(route('tours.index'), '/'))
                    @include('partials.mega-menu', ['item' => $item])
                @elseif ($item->children->isNotEmpty())
                    <div class="relative" x-data="{ sub: false }" @mouseenter="sub = true" @mouseleave="sub = false" @keydown.escape="sub = false">
                        <button type="button" @click="sub = !sub" :aria-expanded="sub" class="inline-flex items-center gap-1 rounded-full px-3 py-2 text-[0.95rem] font-medium {{ $item->isCurrent() ? 'text-lagoon-600' : 'text-ink hover:text-lagoon-600' }}">
                            {{ $item->label }} <x-icon name="chevron-down" class="size-4" />
                        </button>
                        <div x-cloak x-show="sub" x-transition.opacity class="absolute left-0 top-full w-64 pt-2">
                            <ul class="rounded-card border border-mist bg-white py-2 shadow-lg shadow-lagoon-900/5">
                                <li><a href="{{ $item->href() }}" class="block px-4 py-2 text-sm font-semibold text-lagoon-700 hover:bg-foam">{{ $item->label }}</a></li>
                                @foreach ($item->children as $child)
                                    <li><a href="{{ $child->href() }}" @if($child->new_tab) target="_blank" rel="noopener" @endif class="block px-4 py-2 text-sm text-ink hover:bg-foam">{{ $child->label }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @else
                    <a href="{{ $item->href() }}" @if($item->new_tab) target="_blank" rel="noopener" @endif
                       class="nav-link whitespace-nowrap rounded-full px-3 py-2 text-[0.95rem] font-medium {{ $item->isCurrent() ? 'text-lagoon-600' : 'text-ink hover:text-lagoon-600' }}"
                       @if($item->isCurrent()) aria-current="page" @endif>{{ $item->label }}</a>
                @endif
            @endforeach
        </nav>

        <div class="flex shrink-0 items-center gap-1 sm:gap-2">
            <a href="{{ route('quote') }}" class="btn btn-primary hidden whitespace-nowrap px-5 py-2.5 text-sm sm:inline-flex lg:hidden xl:inline-flex">Richiedi un preventivo</a>
            <a href="{{ route('quote') }}" class="btn btn-primary px-3 py-2 text-[0.8rem] sm:hidden">Preventivo</a>
            <button type="button" class="inline-flex size-11 items-center justify-center rounded-full text-lagoon-700 hover:bg-foam lg:hidden" @click="$store.mobileNav.open = true" aria-label="Apri il menu" aria-controls="mobile-menu" :aria-expanded="$store.mobileNav.open">
                <x-icon name="menu" class="size-6" />
            </button>
        </div>
    </div>

</header>

{{-- Mobile menu: outside the <header> so its blur effect can never clip the panel --}}
    <div id="mobile-menu" x-data x-cloak x-show="$store.mobileNav.open" @open-quote.window="$store.mobileNav.open = false" class="mobile-menu fixed inset-0 z-[70] lg:hidden" role="dialog" aria-modal="true" aria-label="Menu">
        <div class="absolute inset-0 bg-lagoon-900/50" @click="$store.mobileNav.open = false" x-show="$store.mobileNav.open" x-transition.opacity.duration.250ms></div>
        <div class="absolute inset-y-0 right-0 flex w-[min(22rem,88vw)] flex-col bg-white shadow-2xl" x-show="$store.mobileNav.open" x-trap.inert.noscroll="$store.mobileNav.open"
             x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
             @keydown.escape.window="$store.mobileNav.open = false">
            <div class="flex items-center justify-between border-b border-mist px-5 py-4">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5"><img src="{{ asset('images/logo-mark.png') }}" alt="" class="h-9 w-auto"><span class="leading-tight"><span class="block font-display text-[1.05rem] text-lagoon-800">Sullemani</span><span class="block text-xs text-stone">Escursioni · Zanzibar</span></span></a>
                <button type="button" class="inline-flex size-10 items-center justify-center rounded-full hover:bg-foam" @click="$store.mobileNav.open = false" aria-label="Chiudi il menu"><x-icon name="x" class="size-6" /></button>
            </div>
            <nav class="flex-1 overflow-y-auto overscroll-contain px-3 py-3" aria-label="Menu mobile">
                <ul class="space-y-1">
                    @foreach ($headerMenu as $item)
                        @php $current = $item->isCurrent(); @endphp
                        <li x-data="{ sub: {{ $current && $item->children->isNotEmpty() ? 'true' : 'false' }} }">
                            <div class="flex items-center rounded-xl {{ $current ? 'bg-foam' : '' }}">
                                <a href="{{ $item->href() }}" @if($item->new_tab) target="_blank" rel="noopener" @endif class="flex-1 px-4 py-3.5 text-[1.05rem] font-medium {{ $current ? 'text-lagoon-700' : 'text-ink' }}" @if($current) aria-current="page" @endif>{{ $item->label }}</a>
                                @if ($item->children->isNotEmpty())
                                    <button type="button" @click="sub = !sub" :aria-expanded="sub" class="mr-1 inline-flex size-11 items-center justify-center rounded-full text-stone hover:bg-white" aria-label="Mostra le voci di {{ $item->label }}">
                                        <x-icon name="chevron-down" class="size-5 transition-transform duration-200" ::class="sub && 'rotate-180'" />
                                    </button>
                                @endif
                            </div>
                            @if ($item->children->isNotEmpty())
                                <ul x-show="sub" x-collapse x-cloak class="mb-1 ml-4 border-l-2 border-mist pl-2">
                                    @foreach ($item->children as $child)
                                        <li><a href="{{ $child->href() }}" @if($child->new_tab) target="_blank" rel="noopener" @endif class="block rounded-lg px-3 py-2.5 text-[0.95rem] text-stone hover:bg-foam hover:text-ink">{{ $child->label }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>
            <div class="space-y-2 border-t border-mist p-4">
                <a href="{{ route('quote') }}" class="btn btn-primary w-full">Richiedi un preventivo</a>
                @if ($whatsappUrl)
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn btn-whatsapp w-full"><x-icon name="whatsapp" /> Scrivici su WhatsApp</a>
                @endif
            </div>
        </div>
    </div>

<main id="contenuto" class="flex-1">
    @yield('content')
</main>

<footer class="mt-16 bg-lagoon-800 text-lagoon-100">
    <div class="container-site grid grid-cols-2 gap-x-8 gap-y-12 py-16 lg:grid-cols-12">
        <div class="col-span-2 lg:col-span-4">
            <img src="{{ asset('images/logo-mark-white.png') }}" alt="" class="h-16 w-auto opacity-90" loading="lazy">
            <p class="mt-4 font-display text-2xl text-white">{{ $site['company_name'] }}</p>
            <p class="mt-3 max-w-sm text-[0.95rem] text-lagoon-100/80">{{ $site['company_tagline'] }}</p>
            @if ($links = \App\Support\Settings::socialLinks())
                <ul class="mt-6 flex flex-wrap gap-x-5 gap-y-2 text-sm">
                    @foreach ($links as $label => $url)
                        <li><a href="{{ $url }}" target="_blank" rel="noopener" class="underline decoration-lagoon-400 underline-offset-4 hover:text-white">{{ $label }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="lg:col-span-3">
            <h2 class="font-sans text-sm font-semibold text-white">Esplora</h2>
            <ul class="mt-4 space-y-2.5 text-[0.95rem]">
                @forelse ($menus['footer_explore'] ?? [] as $item)
                    <li><a href="{{ $item->href() }}" class="hover:text-white hover:underline">{{ $item->label }}</a></li>
                @empty
                    <li><a href="{{ route('tours.index') }}" class="hover:text-white hover:underline">Tutte le escursioni</a></li>
                    @foreach ($footerCategories as $cat)
                        <li><a href="{{ route('categories.show', $cat) }}" class="hover:text-white hover:underline">{{ $cat->name }}</a></li>
                    @endforeach
                @endforelse
            </ul>
        </div>

        <div class="lg:col-span-2">
            <h2 class="font-sans text-sm font-semibold text-white">Informazioni</h2>
            <ul class="mt-4 space-y-2.5 text-[0.95rem]">
                @foreach ($menus['footer_info'] ?? [] as $item)
                    <li><a href="{{ $item->href() }}" class="hover:text-white hover:underline">{{ $item->label }}</a></li>
                @endforeach
                @foreach ($footerPages as $p)
                    <li><a href="{{ route('pages.show', $p->slug) }}" class="hover:text-white hover:underline">{{ $p->title }}</a></li>
                @endforeach
            </ul>
        </div>

        <div class="col-span-2 lg:col-span-3">
            <h2 class="font-sans text-sm font-semibold text-white">Contatti</h2>
            <ul class="mt-4 space-y-3 text-[0.95rem]">
                @if ($whatsappUrl)
                    <li><a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 hover:text-white"><x-icon name="whatsapp" class="size-5" /> WhatsApp {{ $site['whatsapp_number'] }}</a></li>
                @endif
                @if (! empty($site['company_phone']))
                    <li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $site['company_phone']) }}" class="inline-flex items-center gap-2 hover:text-white"><x-icon name="phone" /> {{ $site['company_phone'] }}</a></li>
                @endif
                @if (! empty($site['company_email']))
                    <li><a href="mailto:{{ $site['company_email'] }}" class="inline-flex items-center gap-2 break-all hover:text-white"><x-icon name="mail" /> {{ $site['company_email'] }}</a></li>
                @endif
                @if (! empty($site['company_address']))
                    <li class="flex gap-2"><x-icon name="pin" class="mt-0.5 size-5 shrink-0" /> {{ $site['company_address'] }}</li>
                @endif
                <li><a href="{{ route('contact') }}" class="underline decoration-lagoon-400 underline-offset-4 hover:text-white">Scrivici un messaggio</a></li>
            </ul>
        </div>
    </div>
    <div class="border-t border-white/10">
        <div class="container-site flex flex-col gap-2 py-6 text-sm text-lagoon-100/70 sm:flex-row sm:items-center sm:justify-between">
            <p>© {{ date('Y') }} {{ $site['company_legal_name'] ?: $site['company_name'] }}@if(! empty($site['company_registration'])) · {{ $site['company_registration'] }}@endif</p>
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                @if (! empty($site['ga4_measurement_id']))
                    <button type="button" class="text-left underline underline-offset-4 hover:text-white" @click="window.dispatchEvent(new CustomEvent('open-cookie-preferences'))" x-data>Preferenze cookie</button>
                @endif
                <p>Sito sviluppato da <a href="https://shamisaziz.com" target="_blank" rel="noopener" class="font-medium text-white/90 underline decoration-clay-300/60 underline-offset-4 transition-colors hover:text-white hover:decoration-clay-300">Shamis Aziz</a></p>
            </div>
        </div>
    </div>
</footer>

@unless (request()->routeIs('quote'))
    @include('partials.quote-modal')
@endunless

@if ($whatsappUrl && ($site['whatsapp_floating_enabled'] ?? '1') === '1')
    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"
       class="wa-float fixed bottom-5 right-5 z-30 inline-flex size-14 items-center justify-center rounded-full bg-[#1f7a4d] text-white shadow-lg shadow-black/20 transition-transform hover:scale-105 @if(request()->routeIs('tours.show')) max-lg:bottom-24 @endif"
       aria-label="Scrivici su WhatsApp">
        <x-icon name="whatsapp" class="size-7" />
    </a>
@endif

@if (! empty($site['ga4_measurement_id']))
    <div x-data="cookieConsent(@js($site['ga4_measurement_id']))" x-cloak x-show="visible" x-transition.opacity
         class="fixed inset-x-4 bottom-4 z-50 max-w-xl rounded-card border border-mist bg-white p-5 shadow-xl sm:left-6 sm:right-auto" role="dialog" aria-label="Preferenze cookie">
        <p class="text-[0.95rem] text-ink">Usiamo cookie tecnici necessari al funzionamento del sito e, solo con il tuo consenso, cookie statistici di Google Analytics per capire come migliorarlo.
            @if (\App\Models\Page::published()->where('slug', 'cookie-policy')->exists())
                <a href="{{ route('pages.show', 'cookie-policy') }}" class="text-lagoon-600 underline">Cookie Policy</a>
            @endif
        </p>
        <div class="mt-4 flex flex-wrap gap-2">
            <button type="button" class="btn btn-teal px-5 py-2 text-sm" @click="save('granted')">Accetta statistici</button>
            <button type="button" class="btn btn-outline px-5 py-2 text-sm" @click="save('denied')">Solo necessari</button>
        </div>
    </div>
@endif

@stack('scripts')
</body>
</html>
