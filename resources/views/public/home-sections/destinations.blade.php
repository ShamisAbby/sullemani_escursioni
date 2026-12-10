@if ($destinations->isNotEmpty())
    @php $list = $destinations->take(8)->values(); @endphp
    <section class="container-site py-20 lg:py-28">
        <div class="mb-10 flex flex-wrap items-end justify-between gap-6" data-reveal>
            <div class="max-w-2xl">
                <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-clay-600"><span class="h-px w-8 bg-clay-300"></span> Destinazioni</p>
                <h2 class="mt-4 text-3xl text-lagoon-800 sm:text-4xl">{{ $section->title }}</h2>
                @if ($section->subtitle)<p class="mt-3 text-stone">{{ $section->subtitle }}</p>@endif
            </div>
            <a href="{{ route('destinations.index') }}" class="btn btn-outline">Tutte le destinazioni</a>
        </div>

        <ul class="grid auto-rows-[12rem] grid-cols-2 gap-4 sm:auto-rows-[14rem] lg:grid-cols-4" data-reveal-group>
            @foreach ($list as $destination)
                <li class="{{ $loop->first ? 'col-span-2 row-span-2' : '' }}" data-reveal>
                    <a href="{{ route('destinations.show', $destination) }}" class="dest-tile group relative block h-full overflow-hidden rounded-2xl">
                        <div class="absolute inset-0 transition-transform duration-700 ease-out group-hover:scale-[1.07]">
                            <x-image :media="$destination->image" :alt="$destination->name" sizes="{{ $loop->first ? '(min-width: 1024px) 640px, 100vw' : '(min-width: 1024px) 320px, 50vw' }}" class="h-full w-full" />
                        </div>
                        <div class="absolute inset-0 bg-gradient-to-t from-lagoon-900/80 via-lagoon-900/20 to-transparent transition-opacity duration-300 group-hover:from-lagoon-900/90"></div>
                        <div class="absolute inset-x-0 bottom-0 flex items-end justify-between gap-3 p-4 sm:p-5 {{ $loop->first ? 'sm:p-7' : '' }}">
                            <div class="min-w-0">
                                <h3 class="font-display leading-tight text-white {{ $loop->first ? 'text-3xl sm:text-4xl' : 'text-lg sm:text-xl' }}">{{ $destination->name }}</h3>
                                <p class="mt-1 text-sm text-white/80">{{ $destination->tours_count }} {{ $destination->tours_count === 1 ? 'esperienza' : 'esperienze' }}</p>
                                @if ($loop->first && $destination->summary)<p class="mt-3 hidden max-w-md text-white/85 sm:block">{{ $destination->summary }}</p>@endif
                            </div>
                            <span class="hidden size-10 shrink-0 translate-y-1 sm:inline-flex items-center justify-center rounded-full bg-white/90 text-lagoon-800 opacity-0 transition duration-300 group-hover:translate-y-0 group-hover:opacity-100" aria-hidden="true"><x-icon name="arrow-right" class="size-4" /></span>
                        </div>
                    </a>
                </li>
            @endforeach
            @if (($list->count() + 3) % 4 === 3)
                <li data-reveal>
                    <a href="{{ route('destinations.index') }}" class="group flex h-full flex-col justify-between rounded-2xl border border-dashed border-lagoon-200 bg-lagoon-50/60 p-5 transition-colors hover:border-lagoon-400 hover:bg-lagoon-50">
                        <span class="inline-flex size-10 items-center justify-center rounded-full bg-white text-lagoon-600 ring-1 ring-mist"><x-icon name="map" class="size-5" /></span>
                        <span>
                            <span class="block font-display text-xl text-lagoon-800">Tutte le destinazioni</span>
                            <span class="mt-1 inline-flex items-center gap-1.5 text-sm font-semibold text-lagoon-600">Esplora la mappa dei luoghi <x-icon name="arrow-right" class="size-4 transition-transform group-hover:translate-x-1" /></span>
                        </span>
                    </a>
                </li>
            @endif
        </ul>
    </section>
@endif
