@extends('layouts.public')

@section('content')
<section class="page-hero border-b border-mist">
    <div class="page-intro container-site py-12 lg:py-16">
        <x-breadcrumbs :seo="$seo" />
        <h1 class="mt-4 text-4xl text-lagoon-800 sm:text-5xl">{{ $page?->title ?: 'Destinazioni' }}</h1>
        <p class="mt-4 max-w-2xl text-lg text-stone">{{ $page?->excerpt ?: 'Dalle isole e i banchi di sabbia di Zanzibar ai grandi parchi della Tanzania: i luoghi delle nostre escursioni.' }}</p>
    </div>
</section>

@php
    $regionInfo = [
        'zanzibar' => ['icon' => 'sun', 'text' => "Spiagge, banchi di sabbia, isole e la storia di Stone Town."],
        'tanzania' => ['icon' => 'binoculars', 'text' => 'I grandi parchi nazionali per i safari tra savana, crateri e fiumi.'],
    ];
@endphp
@foreach (\App\Models\Destination::REGIONS as $region => $label)
    @if (($destinations[$region] ?? collect())->isNotEmpty())
    @php $list = $destinations[$region]; $info = $regionInfo[$region] ?? ['icon' => 'pin', 'text' => null]; @endphp
    <section class="{{ $loop->even ? 'bg-foam/60' : '' }}">
        <div class="container-site py-14 lg:py-20">
            <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
                <div class="flex items-center gap-4">
                    <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-2xl bg-white text-lagoon-600 shadow-sm ring-1 ring-mist"><x-icon :name="$info['icon']" class="size-6" /></span>
                    <div>
                        <h2 class="text-3xl text-lagoon-800 sm:text-4xl">{{ $label }}</h2>
                        @if ($info['text'])<p class="mt-1 text-stone">{{ $info['text'] }}</p>@endif
                    </div>
                </div>
                <p class="text-sm font-medium text-stone">{{ $list->count() }} {{ $list->count() === 1 ? 'destinazione' : 'destinazioni' }}</p>
            </div>

            <div class="mt-9 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                @foreach ($list as $destination)
                    @php $n = $destination->tours_count; @endphp
                    <article class="dest-card group relative overflow-hidden rounded-[1.25rem] bg-lagoon-900 shadow-sm ring-1 ring-black/5 transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-lagoon-900/15 has-[a:focus-visible]:ring-4 has-[a:focus-visible]:ring-clay-500" data-reveal>
                        <div class="aspect-[4/3] sm:aspect-[4/5]">
                            <div class="absolute inset-0 transition-transform duration-700 ease-out group-hover:scale-[1.06]">
                                <x-image :media="$destination->image" :alt="$destination->name" sizes="(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw" class="h-full w-full" />
                            </div>
                            <div class="absolute inset-0 bg-gradient-to-t from-lagoon-900/90 via-lagoon-900/25 to-transparent"></div>
                        </div>

                        <span class="absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-full bg-white/90 px-3 py-1.5 text-xs font-semibold text-lagoon-800 shadow-sm backdrop-blur-sm">
                            <x-icon name="compass" class="size-3.5 text-clay-600" />
                            {{ $n ? $n.' '.($n === 1 ? 'esperienza' : 'esperienze') : 'Su richiesta' }}
                        </span>

                        <div class="absolute inset-x-0 bottom-0 p-5 sm:p-6">
                            <h3 class="font-display text-2xl leading-tight text-white sm:text-[1.7rem]">
                                <a href="{{ route('destinations.show', $destination) }}" class="after:absolute after:inset-0 focus:outline-none">{{ $destination->name }}</a>
                            </h3>
                            @if ($destination->summary)
                                <p class="mt-2 line-clamp-2 text-[0.95rem] leading-relaxed text-white/85">{{ $destination->summary }}</p>
                            @endif
                            <span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-white">
                                Scopri la destinazione
                                <span class="inline-flex size-7 items-center justify-center rounded-full bg-white/15 ring-1 ring-white/30 transition duration-300 group-hover:translate-x-1 group-hover:bg-clay-500 group-hover:ring-clay-500"><x-icon name="arrow-right" class="size-3.5" /></span>
                            </span>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
    @endif
@endforeach
@endsection
