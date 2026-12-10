@extends('layouts.public')

@section('content')
<section class="relative isolate overflow-hidden bg-lagoon-700 text-white">
    @if ($category->image)
        <x-image :media="$category->image" :alt="$category->name" eager class="absolute inset-0 -z-10 h-full w-full" />
        <div class="absolute inset-0 -z-10 bg-lagoon-900/60"></div>
    @else
        <img src="{{ asset('images/logo-mark-white.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -right-10 top-1/2 -z-10 w-[32rem] -translate-y-1/2 opacity-10">
    @endif
    <div class="page-intro container-site py-16 lg:py-24">
        <x-breadcrumbs :seo="$seo" light />
        <h1 class="mt-5 max-w-3xl text-4xl sm:text-5xl">{{ $category->name }}</h1>
        @if ($category->summary)<p class="mt-5 max-w-2xl text-lg text-lagoon-50/90">{{ $category->summary }}</p>@endif
    </div>
</section>

<section class="container-site py-14">
    @if ($tours->isEmpty())
        <div class="max-w-xl">
            <h2 class="text-2xl text-lagoon-800">Nuove esperienze in arrivo</h2>
            <p class="mt-3 text-stone">Al momento non ci sono escursioni pubblicate in questa categoria. Scrivici: possiamo organizzare un'esperienza su misura.</p>
            <a href="{{ route('quote') }}" class="btn btn-primary mt-6">Richiedi un preventivo</a>
        </div>
    @else
        <div class="grid gap-7 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
            @foreach ($tours as $tour)
                <x-tour-card :tour="$tour" heading-level="h2" />
            @endforeach
        </div>
        <div class="mt-14">{{ $tours->links() }}</div>
    @endif

    @if ($category->description)
        <div class="prose-site mt-20 border-t border-mist pt-12">{!! $category->description !!}</div>
    @endif
</section>
@endsection
