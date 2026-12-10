@if ($section->items())
    @php $stepIcons = ['compass', 'send', 'check-circle', 'sun']; @endphp
    <section class="relative overflow-hidden bg-white py-20 lg:py-28">
        <div class="container-site">
            <div class="mx-auto mb-14 max-w-2xl text-center" data-reveal>
                <p class="inline-flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-clay-600"><span class="h-px w-8 bg-clay-300"></span> In 4 passi <span class="h-px w-8 bg-clay-300"></span></p>
                <h2 class="mt-4 text-3xl text-lagoon-800 sm:text-4xl">{{ $section->title }}</h2>
                @if ($section->subtitle)<p class="mt-3 text-stone">{{ $section->subtitle }}</p>@endif
            </div>

            <ol class="relative grid gap-6 md:grid-cols-2 lg:grid-cols-4 lg:gap-8" data-reveal-group>
                {{-- dashed route connecting the steps (desktop) --}}
                <span class="pointer-events-none absolute left-[12.5%] right-[12.5%] top-9 hidden border-t-2 border-dashed border-lagoon-200 lg:block" aria-hidden="true"></span>
                @foreach ($section->items() as $item)
                    <li class="step relative flex flex-col items-center text-center" data-reveal>
                        <span class="relative z-10 inline-flex size-[4.5rem] items-center justify-center rounded-full bg-white ring-1 ring-mist shadow-[0_12px_28px_-14px_rgb(16_46_50/0.35)] transition-transform duration-300 hover:scale-105">
                            <span class="inline-flex size-14 items-center justify-center rounded-full bg-lagoon-50 text-lagoon-600">
                                <x-icon :name="$item['icon'] ?? ($stepIcons[$loop->index] ?? 'check')" class="size-6" />
                            </span>
                            <span class="absolute -right-1 -top-1 inline-flex size-7 items-center justify-center rounded-full bg-clay-500 text-sm font-semibold text-white ring-4 ring-white">{{ $loop->iteration }}</span>
                        </span>
                        <div class="mt-6 w-full flex-1 rounded-2xl bg-foam/70 px-6 pb-7 pt-6 ring-1 ring-mist/70">
                            <h3 class="text-xl text-lagoon-800">{{ $item['title'] ?? '' }}</h3>
                            <p class="mt-2 text-[0.95rem] leading-relaxed text-stone">{{ $item['text'] ?? '' }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>

            <div class="mt-12 flex flex-wrap items-center justify-center gap-3" data-reveal>
                <a href="{{ route('tours.index') }}" class="btn btn-primary">Scegli la tua escursione <x-icon name="arrow-right" class="size-4" /></a>
                <span class="inline-flex items-center gap-2 rounded-full bg-lagoon-50 px-4 py-2 text-sm font-medium text-lagoon-700"><x-icon name="shield" class="size-4" /> Nessun pagamento online</span>
            </div>
        </div>
    </section>
@endif
