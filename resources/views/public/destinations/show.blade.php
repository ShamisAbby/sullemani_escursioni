@extends('layouts.public')

@section('content')
<section class="relative isolate overflow-hidden bg-lagoon-700 text-white">
    @if ($destination->image)
        <x-image :media="$destination->image" :alt="$destination->name" eager class="absolute inset-0 -z-10 h-full w-full" />
        <div class="absolute inset-0 -z-10 bg-lagoon-900/55"></div>
    @else
        <img src="{{ asset('images/logo-mark-white.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -right-10 top-1/2 -z-10 w-[32rem] -translate-y-1/2 opacity-10">
    @endif
    <div class="page-intro container-site py-16 lg:py-24">
        <x-breadcrumbs :seo="$seo" light />
        <p class="mt-5 text-lagoon-100">{{ \App\Models\Destination::REGIONS[$destination->region] ?? '' }}</p>
        <h1 class="mt-2 max-w-3xl text-4xl sm:text-5xl">{{ $destination->name }}</h1>
        @if ($destination->summary)<p class="mt-5 max-w-2xl text-lg text-lagoon-50/90">{{ $destination->summary }}</p>@endif
    </div>
</section>

<div class="container-site grid gap-14 py-14 lg:grid-cols-12">
    @if ($destination->description)
        <div class="prose-site lg:col-span-7">{!! $destination->description !!}</div>
    @endif
    <section class="{{ $destination->description ? 'lg:col-span-12' : 'lg:col-span-12' }}">
        <h2 class="text-3xl text-lagoon-800">Esperienze a {{ $destination->name }}</h2>
        @if ($tours->isEmpty())
            <p class="mt-4 text-stone">Non ci sono ancora escursioni pubblicate per questa destinazione. <a href="{{ route('quote') }}" class="text-lagoon-600 underline">Chiedici una proposta</a>.</p>
        @else
            <div class="mt-8 grid gap-7 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                @foreach ($tours as $tour)
                    <x-tour-card :tour="$tour" />
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
