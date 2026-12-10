@props(['tour', 'headingLevel' => 'h3'])
<article class="tour-card group relative flex flex-col overflow-hidden rounded-card bg-white" data-reveal>
    <div class="card-media relative aspect-[4/3] overflow-hidden">
        <x-image :media="$tour->cardImage()" :alt="$tour->title" sizes="(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw"
                 class="h-full w-full transition-transform duration-700 ease-out group-hover:scale-[1.06]" />
        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-1/3 bg-gradient-to-t from-black/25 to-transparent opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>
        @if ($tour->destination)
            <span class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-full bg-white/90 px-2.5 py-1 text-xs font-medium text-lagoon-700 backdrop-blur-sm">
                <x-icon name="pin" class="size-3.5" />{{ $tour->destination->name }}
            </span>
        @endif
        <span class="card-peek absolute bottom-3 right-3 inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-lagoon-800 shadow-md" aria-hidden="true">
            Vedi i dettagli <x-icon name="arrow-right" class="size-3.5" />
        </span>
    </div>
    <div class="flex flex-1 flex-col p-5">
        <{{ $headingLevel }} class="card-title text-xl text-lagoon-800 transition-colors group-hover:text-lagoon-600">
            <a href="{{ route('tours.show', $tour) }}" class="after:absolute after:inset-0 after:z-10 focus-visible:outline-none">{{ $tour->title }}</a>
        </{{ $headingLevel }}>
        @if ($tour->summary)
            <p class="mt-2 line-clamp-3 text-[0.95rem] text-stone">{{ $tour->summary }}</p>
        @endif
        <div class="mt-auto pt-4">
            <div class="flex items-center justify-between gap-3 text-sm">
                @if ($tour->durationText())
                    <span class="inline-flex items-center gap-1.5 text-stone"><x-icon name="clock" class="size-4" />{{ $tour->durationText() }}</span>
                @endif
                <span class="card-price ml-auto text-right font-semibold text-clay-600">{{ $tour->priceLabel() }}</span>
            </div>
            <div class="mt-4 flex items-center justify-between border-t border-mist pt-4">
                <span class="text-sm font-semibold text-lagoon-600 transition-colors group-hover:text-lagoon-800">Scopri l’escursione</span>
                <span class="card-arrow inline-flex size-9 items-center justify-center rounded-full bg-lagoon-50 text-lagoon-600 ring-1 ring-lagoon-100 group-hover:bg-lagoon-600 group-hover:text-white group-hover:ring-lagoon-600 group-focus-within:bg-lagoon-600 group-focus-within:text-white" aria-hidden="true">
                    <x-icon name="arrow-right" class="size-4" />
                </span>
            </div>
        </div>
    </div>
</article>
