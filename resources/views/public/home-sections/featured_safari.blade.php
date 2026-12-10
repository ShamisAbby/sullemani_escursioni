@if ($safariTours->isNotEmpty())
    <section class="mt-16 bg-white py-20">
        <div class="container-site">
            <div class="mb-10 flex flex-wrap items-end justify-between gap-4" data-reveal>
                <div class="max-w-2xl">
                    <h2 class="text-3xl text-lagoon-800 sm:text-4xl">{{ $section->title }}</h2>
                    @if ($section->subtitle)<p class="mt-3 text-stone">{{ $section->subtitle }}</p>@endif
                </div>
                <a href="{{ $section->data['cta_primary_url'] ?? route('tours.index') }}" class="btn btn-outline">{{ $section->data['cta_primary_label'] ?? 'Tutti i safari' }}</a>
            </div>
            <div class="m-carousel grid gap-7 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                @foreach ($safariTours->take(6) as $tour)
                    <x-tour-card :tour="$tour" />
                @endforeach
                @php
                    $fill = (3 - ($safariTours->take(6)->count() % 3)) % 3;
                    $moreImage = ! empty($section->data['more_image_id']) ? \App\Models\Media::find($section->data['more_image_id']) : null;
                @endphp
                @if ($fill)
                    <a href="{{ $section->data['cta_primary_url'] ?? route('tours.index') }}" data-reveal
                       class="more-card group relative isolate hidden min-h-[24rem] flex-col justify-end overflow-hidden rounded-card p-8 text-white lg:flex {{ $fill === 2 ? 'lg:col-span-2' : '' }}">
                        <div class="absolute inset-0 -z-20 transition-transform duration-[1.2s] ease-out group-hover:scale-105">
                            @if ($moreImage)
                                <x-image :media="$moreImage" :alt="$moreImage->alt" sizes="(min-width: 1024px) 400px, 100vw" class="h-full w-full" />
                            @else
                                <x-scene name="savanna" class="h-full w-full" />
                            @endif
                        </div>
                        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-lagoon-900/85 via-lagoon-900/35 via-45% to-transparent to-70% transition-opacity duration-500 group-hover:opacity-95"></div>
                        <span class="absolute left-8 top-8 inline-flex size-12 items-center justify-center rounded-full bg-white/15 text-white ring-1 ring-white/30 backdrop-blur-sm"><x-icon name="compass" class="size-6" /></span>
                        <span class="block font-display text-[1.9rem] leading-tight">Tutti i safari</span>
                        <span class="mt-2 block text-white/85">Dal safari in giornata ai programmi di più giorni nei parchi della Tanzania.</span>
                        <span class="mt-6 inline-flex w-fit items-center gap-2 rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-lagoon-800 transition-colors group-hover:bg-clay-500 group-hover:text-white">Scopri tutte <x-icon name="arrow-right" class="size-4 transition-transform group-hover:translate-x-1" /></span>
                    </a>
                @endif
            </div>
        </div>
    </section>
    @endif
