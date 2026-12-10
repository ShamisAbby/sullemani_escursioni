@extends('layouts.public')

@php
    $hero = $sections->get('hero');
    $slides = \App\Models\Media::whereIn('id', $hero?->data['slides'] ?? [])->get()->sortBy(fn ($m) => array_search($m->id, $hero->data['slides']))->values();
    $whatsappUrl = \App\Support\Settings::whatsappUrl();
    $categories = \App\Models\Category::published()->where('show_in_menu', true)->ordered()->get();
@endphp

@section('content')

{{-- ========== HERO ========== --}}
@if ($hero)
<section class="relative isolate overflow-hidden bg-lagoon-700 text-white"
         @if ($slides->count() > 1) x-data="{ i: 0, n: {{ $slides->count() }} }" x-init="if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) setInterval(() => i = (i + 1) % n, 6500)" @endif>
    @if ($slides->isNotEmpty())
        @foreach ($slides as $idx => $slide)
            <div class="absolute inset-0 -z-10 overflow-hidden transition-opacity duration-1000 {{ $slides->count() === 1 ? 'hero-photo-active' : '' }}" @if ($slides->count() > 1) :class="i === {{ $idx }} ? 'opacity-100 hero-photo-active' : 'opacity-0'" @endif>
                <x-image :media="$slide" :alt="$slide->alt" :eager="$idx === 0" sizes="100vw" class="h-full w-full" />
            </div>
        @endforeach
        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-lagoon-900/85 via-lagoon-900/35 to-lagoon-900/10"></div>
    @else
        {{-- No photos yet: the logo's line drawing carries the hero --}}
        <img src="{{ asset('images/logo-mark-white.png') }}" alt="" aria-hidden="true"
             class="hero-art pointer-events-none absolute -right-16 top-1/2 -z-10 w-[min(46rem,95vw)] -translate-y-1/2 opacity-[0.13] sm:-right-10 lg:right-0">
    @endif

    <div class="hero-full container-site flex flex-col pb-8 pt-16 lg:pb-10">
        <div class="flex flex-1 flex-col justify-center py-6">
        <div class="max-w-3xl">
            @if ($hero->eyebrow)
                <p class="hero-step mb-4 text-base text-lagoon-100" style="--step:0">{{ $hero->eyebrow }}</p>
            @endif
            <h1 class="hero-step text-[2.6rem] leading-[1.05] sm:text-6xl lg:text-7xl" style="--step:1">{{ $hero->title }}</h1>
            @if ($hero->subtitle)
                <p class="hero-step mt-6 max-w-2xl text-lg text-lagoon-50/90 sm:text-xl" style="--step:2">{{ $hero->subtitle }}</p>
            @endif
            <div class="hero-step mt-9 flex flex-wrap gap-3" style="--step:3">
                <a href="{{ $hero->data['cta_primary_url'] ?? route('tours.index') }}" class="btn btn-primary max-sm:w-full">{{ $hero->data['cta_primary_label'] ?? 'Scopri le escursioni' }}</a>
                <a href="{{ $hero->data['cta_secondary_url'] ?? route('quote') }}" class="btn btn-ghost-light max-sm:w-full">{{ $hero->data['cta_secondary_label'] ?? 'Richiedi un preventivo' }}</a>
            </div>
            @php $years = (int) \App\Support\Settings::get('years_experience'); @endphp
            <ul class="hero-step mt-10 flex flex-wrap gap-x-7 gap-y-3 text-sm text-lagoon-50/90" style="--step:4">
                @if ($years)<li class="inline-flex items-center gap-2"><span class="inline-flex size-7 items-center justify-center rounded-full bg-white/10 ring-1 ring-white/20"><x-icon name="compass" class="size-4" /></span>{{ $years }} anni di esperienza</li>@endif
                <li class="inline-flex items-center gap-2"><span class="inline-flex size-7 items-center justify-center rounded-full bg-white/10 ring-1 ring-white/20"><x-icon name="shield" class="size-4" /></span>Conferma scritta prima della partenza</li>
                <li class="inline-flex items-center gap-2"><span class="inline-flex size-7 items-center justify-center rounded-full bg-white/10 ring-1 ring-white/20"><x-icon name="check-circle" class="size-4" /></span>Nessun pagamento online</li>
            </ul>
        </div>
        </div>

        @if ($categories->isNotEmpty())
            <nav aria-label="Tipi di esperienza" class="hero-step mt-8 border-t border-white/20 pt-6" style="--step:5">
                <ul class="flex flex-wrap gap-x-7 gap-y-3 text-[0.95rem]">
                    @foreach ($categories as $cat)
                        <li><a href="{{ route('categories.show', $cat) }}" class="text-white/85 underline decoration-white/30 underline-offset-[6px] hover:text-white hover:decoration-white">{{ $cat->name }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        {{-- Scroll cue --}}
        <a href="#dopo-hero" class="hero-step hero-scroll absolute bottom-8 right-8 hidden flex-col items-center gap-1 text-xs text-white/70 hover:text-white md:flex" style="--step:6" aria-label="Scorri verso il basso">
            <span class="flex h-9 w-6 justify-center rounded-full border border-white/40 pt-1.5"><span class="hero-scroll-dot block size-1.5 rounded-full bg-white"></span></span>
        </a>
    </div>
</section>
<div id="dopo-hero" class="scroll-mt-20"></div>
@endif

@foreach ($sections->toBase()->except('hero') as $key => $section)
    @includeIf('public.home-sections.'.$key, ['section' => $section])
@endforeach

@endsection
