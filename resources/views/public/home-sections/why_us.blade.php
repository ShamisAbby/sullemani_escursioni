@if ($section->items())
    <section class="relative isolate overflow-hidden bg-lagoon-800 py-20 text-white lg:py-28">
        <img src="{{ asset('images/logo-mark-white.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -bottom-24 -left-24 -z-10 w-[34rem] max-w-[80vw] opacity-[0.06]">
        <div class="pointer-events-none absolute -right-40 -top-40 -z-10 size-[30rem] rounded-full bg-lagoon-500/25 blur-3xl" aria-hidden="true"></div>

        <div class="container-site grid items-start gap-12 lg:grid-cols-12 lg:gap-16">
            <div class="lg:sticky lg:top-28 lg:col-span-4" data-reveal>
                <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-clay-300"><span class="h-px w-8 bg-clay-300"></span> Perché noi</p>
                <h2 class="mt-4 text-3xl leading-tight text-white sm:text-[2.6rem]">{{ $section->title }}</h2>
                @if ($section->subtitle)<p class="mt-5 text-lg leading-relaxed text-lagoon-100/80">{{ $section->subtitle }}</p>@endif
                <a href="{{ route('quote') }}" class="btn mt-8 bg-white text-lagoon-800 hover:bg-lagoon-50">Richiedi un preventivo <x-icon name="arrow-right" class="size-4" /></a>
            </div>

            <ul class="grid gap-5 sm:grid-cols-2 lg:col-span-8" data-reveal-group>
                @foreach ($section->items() as $item)
                    <li class="why-card group relative overflow-hidden rounded-2xl bg-white/[0.06] p-7 ring-1 ring-white/10 backdrop-blur-sm transition duration-300 hover:-translate-y-1 hover:bg-white/[0.1] hover:ring-white/20 {{ $loop->iteration % 2 === 0 ? 'sm:translate-y-8 sm:hover:translate-y-7' : '' }}" data-reveal>
                        <span class="absolute right-6 top-5 font-display text-5xl leading-none text-white/[0.07]">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="inline-flex size-12 items-center justify-center rounded-xl bg-clay-500 text-white shadow-lg shadow-black/20 transition-transform duration-300 group-hover:scale-110 group-hover:-rotate-6">
                            <x-icon :name="$item['icon'] ?? 'check'" class="size-6" />
                        </span>
                        <h3 class="mt-6 font-sans text-lg font-semibold text-white">{{ $item['title'] ?? '' }}</h3>
                        <p class="mt-2 leading-relaxed text-lagoon-100/75">{{ $item['text'] ?? '' }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
