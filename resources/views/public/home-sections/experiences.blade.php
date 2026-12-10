@if ($section->items())
    <section class="container-site py-20 lg:py-24">
        <div class="mb-10 max-w-2xl" data-reveal>
            <h2 class="text-3xl text-lagoon-800 sm:text-4xl">{{ $section->title }}</h2>
            @if ($section->subtitle)<p class="mt-3 text-stone">{{ $section->subtitle }}</p>@endif
        </div>
        <div class="m-tight grid grid-cols-2 gap-px overflow-hidden rounded-card border border-mist bg-mist lg:grid-cols-4" data-reveal-group>
            @foreach ($section->items() as $item)
                <a href="{{ $item['url'] ?? route('tours.index') }}" class="arrow-link group flex flex-col bg-white p-7 transition-colors duration-300 hover:bg-foam" data-reveal>
                    <x-icon :name="$item['icon'] ?? 'compass'" class="size-8 text-clay-500" />
                    <h3 class="mt-5 text-xl text-lagoon-800">{{ $item['title'] ?? '' }}</h3>
                    <p class="mt-2 flex-1 text-[0.95rem] text-stone">{{ $item['text'] ?? '' }}</p>
                    <span class="mt-5 inline-flex items-center gap-1 text-sm font-semibold text-lagoon-600 group-hover:text-lagoon-800">Vedi le esperienze <x-icon name="chevron-right" class="size-4" /></span>
                </a>
            @endforeach
        </div>
    </section>
    @endif
