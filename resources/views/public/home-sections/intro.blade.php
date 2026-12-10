@php
    $introImage = ! empty($section->data['image_id']) ? \App\Models\Media::find($section->data['image_id']) : null;
    $years = (int) \App\Support\Settings::get('years_experience');
@endphp
<section class="relative overflow-hidden py-20 lg:py-28">
    {{-- soft decorative wash --}}
    <div class="pointer-events-none absolute -left-40 top-10 -z-10 size-[34rem] rounded-full bg-lagoon-100/50 blur-3xl" aria-hidden="true"></div>

    <div class="container-site grid items-center gap-14 lg:grid-cols-12 lg:gap-16">
        {{-- Visual --}}
        <div class="relative lg:col-span-6" data-reveal>
            <div class="intro-visual relative aspect-[6/5] overflow-hidden rounded-[1.75rem] shadow-[0_30px_60px_-30px_rgb(16_46_50/0.45)]">
                @if ($introImage)
                    <x-image :media="$introImage" :alt="$introImage->alt" sizes="(min-width: 1024px) 600px, 100vw" class="h-full w-full" />
                @else
                    <x-scene name="beach" class="h-full w-full" />
                @endif
                <div class="absolute inset-0 bg-gradient-to-t from-lagoon-900/15 via-transparent to-transparent"></div>
                <span class="absolute left-5 top-5 inline-flex items-center gap-1.5 rounded-full bg-white/90 px-3.5 py-1.5 text-sm font-medium text-lagoon-800 shadow-sm backdrop-blur">
                    <x-icon name="pin" class="size-4" /> Zanzibar · Tanzania
                </span>
            </div>

            @if ($years)
                <div class="intro-badge absolute -bottom-7 right-4 flex items-center gap-4 rounded-2xl bg-white px-6 py-5 shadow-[0_20px_45px_-20px_rgb(16_46_50/0.4)] ring-1 ring-mist sm:-right-6">
                    <span class="font-display text-5xl leading-none text-clay-500">{{ $years }}</span>
                    <span class="text-sm leading-snug text-stone">anni di esperienza<br><span class="font-semibold text-ink">nel turismo a Zanzibar</span></span>
                </div>
            @endif
            <div class="pointer-events-none absolute -left-5 -top-5 -z-10 size-28 rounded-3xl border-2 border-dashed border-clay-300/70" aria-hidden="true"></div>
        </div>

        {{-- Text --}}
        <div class="lg:col-span-6 lg:pl-4" data-reveal>
            <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-clay-600">
                <span class="h-px w-8 bg-clay-300"></span> Benvenuti
            </p>
            <h2 class="mt-4 text-3xl leading-tight text-lagoon-800 sm:text-[2.6rem]">{{ $section->title }}</h2>
            @if ($section->subtitle)<p class="mt-6 text-xl leading-relaxed text-ink">{{ $section->subtitle }}</p>@endif
            @if ($section->body)
                <div class="mt-5 space-y-4 leading-relaxed text-stone">{!! nl2br(e($section->body)) !!}</div>
            @endif

            <ul class="mt-8 grid gap-3 sm:grid-cols-2">
                @foreach ([['compass', 'Guida locale esperta'], ['shield', 'Conferma scritta prima della partenza'], ['chat', 'Risposta personale e rapida'], ['heart', 'Programmi anche su misura']] as [$icon, $text])
                    <li class="flex items-center gap-3 rounded-xl bg-white px-4 py-3 text-[0.95rem] font-medium text-ink shadow-[0_1px_2px_rgb(16_46_50/0.04),0_8px_20px_-14px_rgb(16_46_50/0.25)]">
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-lagoon-50 text-lagoon-600"><x-icon :name="$icon" class="size-[1.1rem]" /></span>
                        {{ $text }}
                    </li>
                @endforeach
            </ul>

            <div class="mt-9 flex flex-wrap items-center gap-x-6 gap-y-3">
                @if ($section->data['cta_primary_url'] ?? null)
                    <a href="{{ $section->data['cta_primary_url'] }}" class="btn btn-primary">{{ $section->data['cta_primary_label'] ?? 'Scopri di più' }} <x-icon name="arrow-right" class="size-4" /></a>
                @endif
                <a href="{{ route('quote') }}" class="arrow-link inline-flex items-center gap-1.5 font-semibold text-lagoon-600 hover:text-lagoon-800">Richiedi un preventivo <x-icon name="chevron-right" class="size-4" /></a>
            </div>
        </div>
    </div>
</section>
