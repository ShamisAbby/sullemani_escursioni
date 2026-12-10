@extends('layouts.public')

@section('content')
@if ($page->template === 'about')
    @include('public.pages.about')
@else
<section class="page-hero border-b border-mist">
    <div class="page-intro container-site py-12 lg:py-16">
        <x-breadcrumbs :seo="$seo" />
        <h1 class="mt-4 max-w-3xl text-4xl text-lagoon-800 sm:text-5xl">{{ $page->title }}</h1>
        @if ($page->excerpt)<p class="mt-4 max-w-2xl text-lg text-stone">{{ $page->excerpt }}</p>@endif
        @if ($page->template === 'legal')<p class="mt-4 text-sm text-stone">Ultimo aggiornamento: {{ $page->updated_at->translatedFormat('j F Y') }}</p>@endif
    </div>
</section>

<div class="container-site py-14">
    @if ($page->heroImage)
        <x-image :media="$page->heroImage" :alt="$page->title" eager class="mb-12 aspect-[21/9] w-full rounded-card" />
    @endif

    @if ($page->template === 'about')
        @php
            $years = (int) ($site['years_experience'] ?? 0);
            $tourCount = \App\Models\Tour::published()->count();
            $destCount = \App\Models\Destination::query()->where('is_published', true)->count();
        @endphp
        <div class="grid gap-14 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <div class="prose-site">{!! $page->renderedBody() !!}</div>
                <div class="mt-12 flex flex-wrap gap-3">
                    <a href="{{ route('tours.index') }}" class="btn btn-primary">Scopri le escursioni</a>
                    <a href="{{ route('contact') }}" class="btn btn-outline">Contattaci</a>
                </div>
            </div>
            <aside class="lg:col-span-4 lg:col-start-9">
                <div class="relative overflow-hidden rounded-card bg-lagoon-800 p-8 text-white">
                    <img src="{{ asset('images/logo-mark-white.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -bottom-8 -right-10 w-56 opacity-10">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-clay-300">In breve</p>
                    <dl class="relative mt-6 space-y-6">
                        @if ($years)
                            <div><dt class="font-display text-5xl leading-none">{{ $years }}</dt><dd class="mt-1.5 text-lagoon-100/85">anni di esperienza nel turismo</dd></div>
                        @endif
                        @if ($tourCount)
                            <div><dt class="font-display text-5xl leading-none">{{ $tourCount }}</dt><dd class="mt-1.5 text-lagoon-100/85">escursioni e safari da scegliere</dd></div>
                        @endif
                        @if ($destCount)
                            <div><dt class="font-display text-5xl leading-none">{{ $destCount }}</dt><dd class="mt-1.5 text-lagoon-100/85">destinazioni tra Zanzibar e Tanzania</dd></div>
                        @endif
                    </dl>
                    <a href="{{ route('quote') }}" class="btn relative mt-8 w-full bg-white text-lagoon-800 hover:bg-lagoon-50">Richiedi un preventivo</a>
                </div>
            </aside>
        </div>
    @else
        <div class="prose-site">{!! $page->renderedBody() !!}</div>
    @endif
</div>
@endif
@endsection
