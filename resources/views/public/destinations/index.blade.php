@extends('layouts.public')

@section('content')
<section class="page-hero border-b border-mist">
    <div class="page-intro container-site py-12 lg:py-16">
        <x-breadcrumbs :seo="$seo" />
        <h1 class="mt-4 text-4xl text-lagoon-800 sm:text-5xl">{{ $page?->title ?: 'Destinazioni' }}</h1>
        <p class="mt-4 max-w-2xl text-lg text-stone">{{ $page?->excerpt ?: 'Dalle isole e i banchi di sabbia di Zanzibar ai grandi parchi della Tanzania: i luoghi delle nostre escursioni.' }}</p>
    </div>
</section>

@foreach (\App\Models\Destination::REGIONS as $region => $label)
    @if (($destinations[$region] ?? collect())->isNotEmpty())
    <section class="container-site py-14">
        <h2 class="text-3xl text-lagoon-800">{{ $label }}</h2>
        <div class="mt-8 grid gap-7 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
            @foreach ($destinations[$region] as $destination)
                <article class="group relative" data-reveal>
                    <div class="aspect-[3/2] overflow-hidden rounded-card">
                        <x-image :media="$destination->image" :alt="$destination->name" sizes="(min-width: 1024px) 400px, 100vw" class="h-full w-full transition-transform duration-500 group-hover:scale-[1.03]" />
                    </div>
                    <h3 class="mt-4 text-xl text-lagoon-800"><a href="{{ route('destinations.show', $destination) }}" class="after:absolute after:inset-0">{{ $destination->name }}</a></h3>
                    @if ($destination->summary)<p class="mt-2 line-clamp-2 text-[0.95rem] text-stone">{{ $destination->summary }}</p>@endif
                    <p class="mt-2 text-sm font-semibold text-clay-600">{{ $destination->tours_count }} {{ $destination->tours_count === 1 ? 'esperienza' : 'esperienze' }}</p>
                </article>
            @endforeach
        </div>
    </section>
    @endif
@endforeach
@endsection
