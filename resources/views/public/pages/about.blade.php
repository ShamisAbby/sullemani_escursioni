{{-- «Chi siamo» page (template: about). Texts come from the page in Admin → Pages and from the homepage sections. --}}
@php
    $years = (int) ($site['years_experience'] ?? 0);
    $tourCount = \App\Models\Tour::published()->count();
    $destCount = \App\Models\Destination::published()->count();
    $home = \App\Models\HomeSection::whereIn('key', ['why_us', 'how_it_works'])->where('is_visible', true)->get()->keyBy('key');
    $values = $home->get('why_us')?->items() ?? [];
    $steps = $home->get('how_it_works')?->items() ?? [];
    $stepIcons = ['compass', 'send', 'check-circle', 'sun'];
    $page->loadMissing('teamImage');
    $featured = \App\Models\Tour::published()->with(['featuredImage', 'destination'])->orderByDesc('is_featured')->ordered()->take(3)->get();
    $whatsapp = \App\Support\Settings::whatsappUrl();
@endphp

{{-- Hero --}}
<section class="relative isolate overflow-hidden bg-lagoon-800 text-white">
    <div class="absolute inset-0 -z-20">
        @if ($page->heroImage)
            <x-image :media="$page->heroImage" :alt="$page->title" eager sizes="100vw" class="h-full w-full" />
        @else
            <div class="h-full w-full bg-gradient-to-br from-lagoon-700 via-lagoon-800 to-lagoon-900"></div>
            <div class="absolute -right-32 -top-40 size-[34rem] rounded-full bg-lagoon-500/30 blur-3xl"></div>
            <div class="absolute -bottom-40 left-1/3 size-[26rem] rounded-full bg-clay-500/15 blur-3xl"></div>
            <img src="{{ asset('images/logo-mark-white.png') }}" alt="" aria-hidden="true" class="absolute right-10 top-1/2 hidden w-[min(34rem,45vw)] -translate-y-1/2 opacity-[0.08] md:block">
        @endif
    </div>
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-lagoon-900/80 via-lagoon-900/40 to-transparent"></div>
    <div class="page-intro container-site py-20 lg:py-28">
        <x-breadcrumbs :seo="$seo" light />
        <p class="mt-8 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-clay-300"><span class="h-px w-8 bg-clay-300"></span> La nostra storia</p>
        <h1 class="mt-4 max-w-3xl text-4xl leading-tight sm:text-6xl">{{ $page->title }}</h1>
        @if ($page->excerpt)<p class="mt-6 max-w-2xl text-lg leading-relaxed text-lagoon-50/90 sm:text-xl">{{ $page->excerpt }}</p>@endif
        <div class="mt-9 flex flex-wrap gap-3">
            <a href="{{ route('tours.index') }}" class="btn btn-primary">Scopri le escursioni</a>
            <a href="{{ route('contact') }}" class="btn btn-ghost-light">Contattaci</a>
        </div>
    </div>
</section>

{{-- Figures --}}
<section class="relative z-10 -mt-10">
    <div class="container-site">
        <dl class="grid grid-cols-3 divide-x divide-mist overflow-hidden rounded-2xl bg-white shadow-[0_20px_50px_-24px_rgb(16_46_50/0.35)] ring-1 ring-mist" data-reveal>
            @foreach (array_filter([
                $years ? [$years, 'anni di esperienza', 'nel turismo a Zanzibar', 'compass'] : null,
                $tourCount ? [$tourCount, 'escursioni e safari', 'tra mare, cultura e natura', 'boat'] : null,
                $destCount ? [$destCount, 'destinazioni', 'tra Zanzibar e Tanzania', 'pin'] : null,
            ]) as [$num, $label, $sub, $icon])
                <div class="flex flex-col items-center gap-3 px-3 py-6 text-center sm:flex-row sm:gap-5 sm:px-7 sm:py-7 sm:text-left">
                    <span class="hidden size-12 shrink-0 sm:inline-flex items-center justify-center rounded-xl bg-lagoon-50 text-lagoon-600"><x-icon :name="$icon" class="size-6" /></span>
                    <div>
                        <dt class="sr-only">{{ $label }}</dt>
                        <dd class="font-display text-3xl leading-none text-lagoon-800 sm:text-4xl">{{ $num }}</dd>
                        <p class="mt-1.5 text-xs font-semibold text-ink sm:text-sm">{{ $label }}</p>
                        <p class="hidden text-xs text-stone sm:block">{{ $sub }}</p>
                    </div>
                </div>
            @endforeach
        </dl>
    </div>
</section>

{{-- Story --}}
<section class="container-site grid items-start gap-14 py-20 lg:grid-cols-12 lg:gap-16 lg:py-24">
    <div class="relative lg:col-span-5" data-reveal>
        <figure class="relative aspect-[4/5] overflow-hidden rounded-[1.75rem] shadow-[0_30px_60px_-30px_rgb(16_46_50/0.45)]">
            @if ($page->teamImage)
                <x-image :media="$page->teamImage" :alt="$page->teamImage->alt ?: ($page->team_caption ?: 'Il team di '.$site['company_name'])" sizes="(min-width: 1024px) 480px, 100vw" class="h-full w-full" />
                @if ($page->team_caption)
                    <figcaption class="absolute inset-x-0 top-0 bg-gradient-to-b from-black/50 to-transparent px-5 pb-10 pt-4 text-sm font-medium text-white">{{ $page->team_caption }}</figcaption>
                @endif
            @else
                <x-scene name="savanna" class="h-full w-full" />
            @endif
        </figure>
        <div class="absolute -bottom-6 left-6 right-6 rounded-2xl bg-white p-5 shadow-[0_20px_45px_-20px_rgb(16_46_50/0.4)] ring-1 ring-mist sm:left-auto sm:-right-6 sm:w-72">
            <p class="flex items-center gap-2 text-sm font-semibold text-lagoon-800"><x-icon name="shield" class="size-5 text-clay-500" /> Guida locale</p>
            <p class="mt-1.5 text-sm text-stone">Formazione allo Zanzibar Institute of Tourism Development.</p>
        </div>
        <div class="pointer-events-none absolute -left-5 -top-5 -z-10 size-28 rounded-3xl border-2 border-dashed border-clay-300/70" aria-hidden="true"></div>
    </div>
    <div class="lg:col-span-7 lg:pt-4" data-reveal>
        <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-clay-600"><span class="h-px w-8 bg-clay-300"></span> Chi c'è dietro</p>
        <div class="prose-site about-prose mt-5 text-[1.05rem]">{!! $page->renderedBody() !!}</div>
    </div>
</section>

{{-- Values --}}
@if ($values)
    <section class="relative isolate overflow-hidden bg-lagoon-800 py-20 text-white lg:py-24">
        <img src="{{ asset('images/logo-mark-white.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -right-20 -top-16 -z-10 w-[28rem] max-w-[70vw] opacity-[0.06]">
        <div class="container-site">
            <div class="max-w-2xl" data-reveal>
                <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-clay-300"><span class="h-px w-8 bg-clay-300"></span> I nostri valori</p>
                <h2 class="mt-4 text-3xl text-white sm:text-4xl">{{ $home->get('why_us')->title }}</h2>
                @if ($home->get('why_us')->subtitle)<p class="mt-3 text-lagoon-100/80">{{ $home->get('why_us')->subtitle }}</p>@endif
            </div>
            <ul class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4" data-reveal-group>
                @foreach ($values as $item)
                    <li class="group rounded-2xl bg-white/[0.06] p-6 ring-1 ring-white/10 transition duration-300 hover:-translate-y-1 hover:bg-white/[0.1]" data-reveal>
                        <span class="inline-flex size-11 items-center justify-center rounded-xl bg-clay-500 text-white transition-transform group-hover:-rotate-6 group-hover:scale-110"><x-icon :name="$item['icon'] ?? 'check'" class="size-5" /></span>
                        <h3 class="mt-5 font-sans text-base font-semibold text-white">{{ $item['title'] ?? '' }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-lagoon-100/75">{{ $item['text'] ?? '' }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif

{{-- How we work --}}
@if ($steps)
    <section class="container-site py-20 lg:py-24">
        <div class="mx-auto mb-12 max-w-2xl text-center" data-reveal>
            <p class="inline-flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-clay-600"><span class="h-px w-8 bg-clay-300"></span> Come lavoriamo <span class="h-px w-8 bg-clay-300"></span></p>
            <h2 class="mt-4 text-3xl text-lagoon-800 sm:text-4xl">{{ $home->get('how_it_works')->title }}</h2>
            @if ($home->get('how_it_works')->subtitle)<p class="mt-3 text-stone">{{ $home->get('how_it_works')->subtitle }}</p>@endif
        </div>
        <ol class="relative grid gap-6 md:grid-cols-2 lg:grid-cols-4" data-reveal-group>
            <span class="pointer-events-none absolute left-[12.5%] right-[12.5%] top-8 hidden border-t-2 border-dashed border-lagoon-200 lg:block" aria-hidden="true"></span>
            @foreach ($steps as $item)
                <li class="relative flex flex-col items-center text-center" data-reveal>
                    <span class="relative z-10 inline-flex size-16 items-center justify-center rounded-full bg-white text-lagoon-600 shadow-[0_12px_28px_-14px_rgb(16_46_50/0.35)] ring-1 ring-mist">
                        <x-icon :name="$item['icon'] ?? ($stepIcons[$loop->index] ?? 'check')" class="size-6" />
                        <span class="absolute -right-1 -top-1 inline-flex size-6 items-center justify-center rounded-full bg-clay-500 text-xs font-semibold text-white ring-4 ring-foam">{{ $loop->iteration }}</span>
                    </span>
                    <h3 class="mt-5 text-lg text-lagoon-800">{{ $item['title'] ?? '' }}</h3>
                    <p class="mt-2 max-w-xs text-[0.95rem] text-stone">{{ $item['text'] ?? '' }}</p>
                </li>
            @endforeach
        </ol>
    </section>
@endif

{{-- A few experiences --}}
@if ($featured->isNotEmpty())
    <section class="bg-white py-20 lg:py-24">
        <div class="container-site">
            <div class="mb-10 flex flex-wrap items-end justify-between gap-4" data-reveal>
                <div>
                    <p class="flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.2em] text-clay-600"><span class="h-px w-8 bg-clay-300"></span> Le nostre esperienze</p>
                    <h2 class="mt-4 text-3xl text-lagoon-800 sm:text-4xl">Da dove iniziare</h2>
                </div>
                <a href="{{ route('tours.index') }}" class="btn btn-outline">Tutte le escursioni</a>
            </div>
            <div class="m-carousel grid gap-7 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                @foreach ($featured as $tour)
                    <x-tour-card :tour="$tour" />
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- Call to action --}}
<section class="container-site py-20">
    <div class="relative isolate overflow-hidden rounded-[1.75rem] bg-clay-500 px-8 py-14 text-white sm:px-14" data-reveal>
        <img src="{{ asset('images/logo-mark-white.png') }}" alt="" aria-hidden="true" class="pointer-events-none absolute -bottom-10 -right-6 -z-10 w-72 opacity-15">
        <div class="max-w-2xl">
            <h2 class="text-3xl text-white sm:text-4xl">Organizziamo insieme il tuo viaggio?</h2>
            <p class="mt-4 text-lg text-white/90">Raccontaci le tue date e cosa ti piacerebbe vivere: ti rispondiamo personalmente con una proposta su misura.</p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('quote') }}" class="btn bg-white text-clay-600 hover:bg-clay-50">Richiedi un preventivo</a>
                @if ($whatsapp)
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-whatsapp"><x-icon name="whatsapp" /> Scrivici su WhatsApp</a>
                @else
                    <a href="{{ route('contact') }}" class="btn border border-white/60 text-white hover:bg-white/10">Contattaci</a>
                @endif
            </div>
        </div>
    </div>
</section>
