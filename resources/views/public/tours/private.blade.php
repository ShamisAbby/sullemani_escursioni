@extends('layouts.public')

@section('content')
<section class="relative isolate overflow-hidden bg-lagoon-700 text-white">
    <img src="{{ asset('images/logo-mark-white.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -right-10 top-1/2 -z-10 w-[32rem] -translate-y-1/2 opacity-10">
    <div class="page-intro container-site py-16 lg:py-24">
        <x-breadcrumbs :seo="$seo" light />
        <h1 class="mt-5 max-w-3xl text-4xl sm:text-5xl">{{ $page?->title ?: 'Tour privati' }}</h1>
        @if ($page?->excerpt)<p class="mt-5 max-w-2xl text-lg text-lagoon-50/90">{{ $page->excerpt }}</p>@endif
        <a href="{{ route('quote') }}" class="btn btn-primary mt-8">Richiedi un tour privato</a>
    </div>
</section>

<div class="container-site py-14">
    @if ($page?->body)
        <div class="prose-site">{!! $page->renderedBody() !!}</div>
    @endif

    @if ($tours->isNotEmpty())
        <h2 class="mt-14 text-3xl text-lagoon-800">Esperienze disponibili anche in privato</h2>
        <div class="mt-8 grid gap-7 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
            @foreach ($tours as $tour)
                <x-tour-card :tour="$tour" />
            @endforeach
        </div>
    @endif
</div>
@endsection
