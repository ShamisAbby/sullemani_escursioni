@extends('layouts.public')

@php
    use App\Support\Money;
    use App\Support\Settings;

    $gallery = collect();
    if ($tour->featuredImage) {
        $gallery->push(['media' => $tour->featuredImage, 'alt' => $tour->featuredImage->alt ?: $tour->title]);
    }
    foreach ($tour->images as $img) {
        if ($img->media && $img->media_id !== $tour->featured_image_id) {
            $gallery->push(['media' => $img->media, 'alt' => $img->altText($tour)]);
        }
    }

    $included = $tour->publicIncluded();
    $excluded = $tour->publicExcluded();
    $hasUnverifiedInclusions = $tour->inclusions->where('needs_review', true)->isNotEmpty();
    $hasOptionInclusions = $tour->activeOptions->contains(fn ($o) => ! empty($o->included));
    $itineraryByDay = $tour->itinerary->groupBy(fn ($i) => $i->day_number ?: 0);
    $multiDay = $itineraryByDay->keys()->filter()->count() > 1;

    $defaultOption = $options->firstWhere('is_default', true) ?? $options->first();
    $bookingConfig = [
        'tour' => [
            'title' => $tour->title,
            'price' => ! empty($tour->group_prices) ? \App\Support\GroupPrices::lowestPerPerson($tour->group_prices) : ($tour->price !== null ? (float) $tour->price : null),
            'groups' => \App\Support\GroupPrices::table($tour->group_prices),
            'child_price' => $tour->child_price !== null ? (float) $tour->child_price : null,
            'basis' => $tour->price_basis?->value,
            'basis_label' => ($tour->price_basis ?? \App\Enums\PriceBasis::PerPerson)->label(),
            'currency' => $tour->currency,
        ],
        'options' => $options,
        'initialOption' => old('tour_option_id', $defaultOption['id'] ?? null),
        'whatsapp' => Settings::whatsappDigits(),
        'old' => ['travel_date' => old('travel_date'), 'adults' => old('adults'), 'children' => old('children'),
            'full_name' => old('full_name'), 'email' => old('email'), 'phone' => old('phone')],
        // After a failed submission, reopen the wizard on the step that needs fixing
        'initialStep' => $errors->hasAny(['tour_option_id', 'travel_date', 'adults', 'children']) ? 1
            : ($errors->hasAny(['full_name', 'email', 'phone', 'country', 'pickup_location', 'preferred_contact']) ? 2
            : ($errors->any() && ! $errors->hasBag('review') ? 3 : 1)),
        'openSheet' => $errors->any() && ! $errors->hasBag('review'),
    ];
    $minDate = now()->addDay()->toDateString();
@endphp

@section('content')
<div x-data="bookingCard(@js($bookingConfig))">

{{-- ========== Title ========== --}}
<section class="container-site pb-6 pt-8 lg:pt-10">
    <x-breadcrumbs :seo="$seo" />
    <div class="mt-5 flex flex-wrap items-end justify-between gap-x-10 gap-y-4">
        <div class="max-w-3xl">
            <h1 class="text-[2.1rem] leading-tight text-lagoon-800 sm:text-5xl">{{ $tour->title }}</h1>
            @if ($tour->tagline)
                <p class="mt-3 text-lg text-stone">{{ $tour->tagline }}</p>
            @endif
        </div>
        @if ($reviewCount)
            <a href="#recensioni" class="inline-flex items-center gap-1.5 text-sm text-stone hover:text-lagoon-700">
                <x-icon name="star" class="size-4 fill-current text-clay-500" />
                <span class="font-semibold text-ink">{{ number_format($avgRating, 1, ',', '') }}</span> · {{ $reviewCount }} {{ $reviewCount === 1 ? 'recensione' : 'recensioni' }}
            </a>
        @endif
    </div>
    <ul class="mt-5 flex flex-wrap gap-x-6 gap-y-2 text-[0.95rem] text-stone">
        @if ($tour->destination)
            <li class="inline-flex items-center gap-1.5"><x-icon name="pin" class="size-4 text-lagoon-500" />
                <a href="{{ route('destinations.show', $tour->destination) }}" class="hover:underline">{{ $tour->destination->name }}</a></li>
        @endif
        @if ($tour->category)
            <li class="inline-flex items-center gap-1.5"><x-icon name="compass" class="size-4 text-lagoon-500" />
                <a href="{{ route('categories.show', $tour->category) }}" class="hover:underline">{{ $tour->category->name }}</a></li>
        @endif
        @if ($tour->durationText())
            <li class="inline-flex items-center gap-1.5"><x-icon name="clock" class="size-4 text-lagoon-500" />{{ $tour->durationText() }}</li>
        @endif
        @if ($tour->min_participants || $tour->max_participants)
            <li class="inline-flex items-center gap-1.5"><x-icon name="users" class="size-4 text-lagoon-500" />
                @if ($tour->min_participants && $tour->max_participants) da {{ $tour->min_participants }} a {{ $tour->max_participants }} persone
                @elseif ($tour->max_participants) fino a {{ $tour->max_participants }} persone
                @else minimo {{ $tour->min_participants }} persone @endif
            </li>
        @endif
    </ul>
</section>

<div class="container-site grid gap-12 lg:grid-cols-[minmax(0,1fr)_23rem] xl:gap-16">
    <div class="min-w-0">

        {{-- ========== A. Gallery ========== --}}
        <section aria-label="Galleria fotografica" x-data="gallery({{ max($gallery->count(), 1) }})" @keydown.left.window="fullscreen && prev()" @keydown.right.window="fullscreen && next()" @keydown.escape.window="fullscreen && close()">
            @if ($gallery->isEmpty())
                <x-image :media="null" :alt="$tour->title" class="aspect-[16/10] w-full rounded-card" />
            @else
                <div class="relative overflow-hidden rounded-card bg-lagoon-100" @touchstart.passive="touchStart" @touchend.passive="touchEnd">
                    <div class="relative aspect-[16/10]">
                        @foreach ($gallery as $i => $g)
                            <div class="absolute inset-0 transition-opacity duration-300" :class="index === {{ $i }} ? 'opacity-100' : 'opacity-0 pointer-events-none'" @if($i > 0) x-cloak @endif>
                                <x-image :media="$g['media']" :alt="$g['alt']" :eager="$i === 0" sizes="(min-width: 1024px) 800px, 100vw" class="h-full w-full" />
                            </div>
                        @endforeach
                    </div>
                    @if ($gallery->count() > 1)
                        <button type="button" @click="prev" class="absolute left-3 top-1/2 inline-flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-lagoon-800 hover:bg-white" aria-label="Foto precedente"><x-icon name="chevron-left" /></button>
                        <button type="button" @click="next" class="absolute right-3 top-1/2 inline-flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-lagoon-800 hover:bg-white" aria-label="Foto successiva"><x-icon name="chevron-right" /></button>
                        <span class="absolute bottom-3 left-3 rounded-full bg-lagoon-900/70 px-3 py-1 text-xs text-white" aria-live="polite"><span x-text="index + 1"></span> / {{ $gallery->count() }}</span>
                    @endif
                    <button type="button" @click="open" class="absolute bottom-3 right-3 inline-flex items-center gap-1.5 rounded-full bg-white/90 px-3 py-1.5 text-xs font-semibold text-lagoon-800 hover:bg-white"><x-icon name="expand" class="size-4" /> Schermo intero</button>
                </div>
                @if ($gallery->count() > 1)
                    <div class="mt-3 flex gap-2 overflow-x-auto pb-1" x-ref="thumbs" role="tablist" aria-label="Miniature">
                        @foreach ($gallery as $i => $g)
                            <button type="button" @click="go({{ $i }})" role="tab" :aria-selected="index === {{ $i }}" aria-label="Foto {{ $i + 1 }}"
                                    class="gallery-thumb relative h-16 w-24 shrink-0 overflow-hidden rounded ring-2 ring-offset-2 ring-offset-foam" :class="index === {{ $i }} ? 'ring-lagoon-500' : 'ring-transparent opacity-70 hover:opacity-100'">
                                <img src="{{ $g['media']->variantUrl('sm') }}" alt="" loading="lazy" class="h-full w-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif

                {{-- Fullscreen --}}
                <div x-cloak x-show="fullscreen" x-transition.opacity class="gallery-full fixed inset-0 z-[60] flex flex-col bg-lagoon-900/95" role="dialog" aria-modal="true" aria-label="Galleria a schermo intero" x-trap.noscroll="fullscreen">
                    <div class="flex items-center justify-between px-4 py-3 text-white">
                        <span class="text-sm"><span x-text="index + 1"></span> / {{ $gallery->count() }}</span>
                        <button type="button" @click="close" class="inline-flex size-11 items-center justify-center rounded-full hover:bg-white/10" aria-label="Chiudi"><x-icon name="x" class="size-6" /></button>
                    </div>
                    <div class="relative flex flex-1 items-center justify-center px-4 pb-6" @touchstart.passive="touchStart" @touchend.passive="touchEnd">
                        @foreach ($gallery as $i => $g)
                            <img x-show="index === {{ $i }}" src="{{ $g['media']->url() }}" alt="{{ $g['alt'] }}" loading="lazy" class="max-h-full max-w-full object-contain">
                        @endforeach
                        @if ($gallery->count() > 1)
                            <button type="button" @click="prev" class="absolute left-4 inline-flex size-12 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25" aria-label="Foto precedente"><x-icon name="chevron-left" /></button>
                            <button type="button" @click="next" class="absolute right-4 inline-flex size-12 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25" aria-label="Foto successiva"><x-icon name="chevron-right" /></button>
                        @endif
                    </div>
                </div>
            @endif
        </section>

        {{-- ========== B. Overview & highlights ========== --}}
        <section class="mt-12" aria-labelledby="panoramica" data-reveal>
            <h2 id="panoramica" class="text-3xl text-lagoon-800">Panoramica</h2>
            @if ($tour->summary)
                <p class="mt-4 text-xl leading-relaxed text-ink">{{ $tour->summary }}</p>
            @endif
            @if ($tour->overview)
                <div class="prose-site mt-5 text-[1.05rem]">{!! $tour->overview !!}</div>
            @endif

            @if (! empty($tour->highlights))
                <h3 class="mt-10 text-2xl text-lagoon-800">Da non perdere</h3>
                <ul class="mt-5 grid gap-x-8 gap-y-3 sm:grid-cols-2">
                    @foreach ($tour->highlights as $h)
                        <li class="flex gap-3"><x-icon name="check" class="mt-1 size-5 shrink-0 text-lagoon-500" /><span>{{ $h }}</span></li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- ========== C. Itinerary ========== --}}
        @if ($tour->itinerary->isNotEmpty())
        <section class="mt-14" aria-labelledby="itinerario" data-reveal>
            <h2 id="itinerario" class="text-3xl text-lagoon-800">Itinerario</h2>
            @foreach ($itineraryByDay as $day => $items)
                @if ($multiDay && $day)
                    <h3 class="mt-8 font-sans text-sm font-semibold text-clay-600">Giorno {{ $day }}</h3>
                @endif
                <ol class="relative mt-5 border-l border-lagoon-200 pl-8" data-reveal-group>
                    @foreach ($items as $item)
                        <li class="relative pb-8 last:pb-0" data-reveal>
                            <span class="absolute -left-[2.55rem] top-0.5 flex size-[1.15rem] items-center justify-center rounded-full border-2 border-lagoon-500 bg-foam"></span>
                            <div class="flex flex-wrap items-baseline gap-x-3">
                                @if ($item->time_label)<span class="text-sm font-semibold text-clay-600">{{ $item->time_label }}</span>@endif
                                <h4 class="font-display text-xl text-lagoon-800">{{ $item->title }}</h4>
                            </div>
                            @if ($item->location || $item->duration_label)
                                <p class="mt-1 flex flex-wrap gap-x-4 text-sm text-stone">
                                    @if ($item->location)<span class="inline-flex items-center gap-1"><x-icon name="pin" class="size-3.5" />{{ $item->location }}</span>@endif
                                    @if ($item->duration_label)<span class="inline-flex items-center gap-1"><x-icon name="clock" class="size-3.5" />{{ $item->duration_label }}</span>@endif
                                </p>
                            @endif
                            @if ($item->description)<p class="mt-2 text-stone">{{ $item->description }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            @endforeach
        </section>
        @endif

        {{-- ========== D. Inclusions / exclusions ========== --}}
        @if ($included->isNotEmpty() || $excluded->isNotEmpty() || $hasUnverifiedInclusions || $hasOptionInclusions)
        <section class="mt-14" aria-labelledby="servizi" data-reveal>
            <h2 id="servizi" class="text-3xl text-lagoon-800">Cosa è incluso</h2>
            <div class="mt-6 grid gap-6 md:grid-cols-2">
                <div class="rounded-card border border-lagoon-200 bg-white p-6">
                    <h3 class="flex items-center gap-2 font-sans text-base font-semibold text-lagoon-700"><x-icon name="check" class="size-5" /> Incluso</h3>
                    <ul class="mt-4 space-y-2.5">
                        @foreach ($included as $inc)
                            <li class="flex gap-2.5"><x-icon name="check" class="mt-1 size-4 shrink-0 text-lagoon-500" />{{ $inc->text }}</li>
                        @endforeach
                        {{-- Services that depend on the selected option (e.g. lunch) --}}
                        <template x-for="item in (option ? option.included : [])" :key="item">
                            <li class="flex gap-2.5"><x-icon name="check" class="mt-1 size-4 shrink-0 text-lagoon-500" /><span><span x-text="item"></span> <span class="text-sm text-stone" x-text="'(' + option.name + ')'"></span></span></li>
                        </template>
                    </ul>
                    @if ($hasUnverifiedInclusions)
                        <p class="mt-4 text-sm text-stone">Gli altri servizi (trasporti, attrezzatura, guida, ingressi) vengono confermati per iscritto insieme alla disponibilità.</p>
                    @endif
                </div>
                @if ($excluded->isNotEmpty())
                <div class="rounded-card border border-mist bg-white p-6">
                    <h3 class="flex items-center gap-2 font-sans text-base font-semibold text-clay-700"><x-icon name="x" class="size-5" /> Non incluso</h3>
                    <ul class="mt-4 space-y-2.5">
                        @foreach ($excluded as $exc)
                            <li class="flex gap-2.5"><x-icon name="x" class="mt-1 size-4 shrink-0 text-clay-500" />{{ $exc->text }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif
            </div>
        </section>
        @endif

        {{-- ========== E. Options ========== --}}
        @if ($options->count() > 1)
        <section class="mt-14" aria-labelledby="opzioni" data-reveal>
            <h2 id="opzioni" class="text-3xl text-lagoon-800">Opzioni disponibili</h2>
            <p class="mt-2 text-stone">Seleziona un'opzione: il modulo di prenotazione si aggiorna automaticamente.</p>
            <div class="mt-6 grid gap-4" role="radiogroup" aria-label="Opzioni">
                @foreach ($options as $opt)
                    <label class="option-card flex cursor-pointer gap-4 rounded-card border bg-white p-5"
                           :class="String(optionId) === '{{ $opt['id'] }}' ? 'border-lagoon-500 ring-1 ring-lagoon-500' : 'border-mist hover:border-lagoon-300'">
                        <input type="radio" name="option_picker" value="{{ $opt['id'] }}" x-model="optionId" class="mt-1.5 size-4 accent-lagoon-500">
                        <span class="flex-1">
                            <span class="flex flex-wrap items-baseline justify-between gap-2">
                                <span class="font-display text-lg text-lagoon-800">{{ $opt['name'] }}</span>
                                <span class="text-sm font-semibold text-clay-600">
                                    {{ $opt['price'] !== null ? (count($opt['groups']) > 1 ? 'da ' : '').Money::format($opt['price'], $tour->currency).' '.$opt['basis_label'] : 'Prezzo su richiesta' }}
                                </span>
                            </span>
                            @if ($opt['duration'])<span class="mt-1 block text-sm text-stone">{{ $opt['duration'] }}</span>@endif
                            @if ($opt['description'])<span class="mt-2 block text-[0.95rem] text-stone">{{ $opt['description'] }}</span>@endif
                        </span>
                    </label>
                @endforeach
            </div>
        </section>
        @endif

        {{-- ========== Prices by group size ========== --}}
        @php
            $groupTables = collect($options)->filter(fn ($o) => count($o['groups']) > 0)->map(fn ($o) => ['name' => $o['name'], 'id' => $o['id'], 'rows' => $o['groups']])->values();
            if ($groupTables->isEmpty() && ! empty($tour->group_prices)) {
                $groupTables = collect([['name' => null, 'id' => null, 'rows' => \App\Support\GroupPrices::table($tour->group_prices)]]);
            }
        @endphp
        @if ($groupTables->isNotEmpty())
        <section class="mt-14" aria-labelledby="prezzi-gruppo" data-reveal>
            <h2 id="prezzi-gruppo" class="text-3xl text-lagoon-800">Prezzi per numero di persone</h2>
            <p class="mt-2 text-stone">Il prezzo a persona scende quando il gruppo è più grande. Prezzi in {{ $tour->currency === 'EUR' ? 'euro' : $tour->currency }}, per l'intero gruppo.</p>
            <div class="mt-6 grid gap-5 {{ $groupTables->count() > 1 ? 'md:grid-cols-2' : '' }}">
                @foreach ($groupTables as $gt)
                    <div class="overflow-hidden rounded-card border border-mist bg-white" @if ($gt['id'] && $groupTables->count() > 1) :class="String(optionId) === '{{ $gt['id'] }}' && 'ring-1 ring-lagoon-500 border-lagoon-500'" @endif>
                        @if ($gt['name'] && count($options) > 1)
                            <p class="border-b border-mist bg-foam px-5 py-3 font-display text-lg text-lagoon-800">{{ $gt['name'] }}</p>
                        @endif
                        <table class="w-full text-left text-[0.95rem]">
                            <thead class="text-xs uppercase tracking-wider text-stone">
                                <tr><th class="px-3 py-3 font-semibold sm:px-5">Persone</th><th class="px-3 py-3 font-semibold sm:px-5">Totale</th><th class="px-3 py-3 text-right font-semibold sm:px-5">A persona</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($gt['rows'] as $row)
                                    <tr class="border-t border-mist transition-colors"
                                        :class="(Number(adults) + Number(children)) === {{ $row['people'] }}{{ $gt['id'] ? " && String(optionId) === '".$gt['id']."'" : '' }} ? 'bg-lagoon-50 font-semibold text-lagoon-800' : ''">
                                        <td class="whitespace-nowrap px-3 py-3 sm:px-5">{{ $row['people'] }} {{ $row['people'] === 1 ? 'persona' : 'persone' }}</td>
                                        <td class="whitespace-nowrap px-3 py-3 sm:px-5">{{ Money::format($row['total'], $tour->currency) }}</td>
                                        <td class="whitespace-nowrap px-3 py-3 text-right text-clay-600 sm:px-5">{{ Money::format($row['per_person'], $tour->currency) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>
            <p class="mt-4 text-sm text-stone">Il totale indicativo conta tutti i partecipanti, adulti e bambini. Per un numero di persone non indicato in tabella ti mandiamo un preventivo. Il prezzo finale ti viene confermato dal nostro team.</p>
        </section>
        @endif

        {{-- Practical information --}}
        @php
            $practical = array_filter([
                'Partenza' => $tour->departure_info,
                'Rientro' => $tour->return_info,
                'Punto d\'incontro' => $tour->meeting_point,
                'Disponibilità' => $tour->availability_info,
            ]);
        @endphp
        @if ($practical || ! empty($tour->what_to_bring) || ! empty($tour->important_info))
        <section class="mt-14" aria-labelledby="info" data-reveal>
            <h2 id="info" class="text-3xl text-lagoon-800">Informazioni pratiche</h2>
            @if ($practical)
                <dl class="mt-6 grid gap-x-8 gap-y-5 sm:grid-cols-2">
                    @foreach ($practical as $label => $value)
                        <div><dt class="text-sm font-semibold text-lagoon-700">{{ $label }}</dt><dd class="mt-1 text-stone">{{ $value }}</dd></div>
                    @endforeach
                </dl>
            @endif
            <div class="mt-8 grid gap-8 md:grid-cols-2">
                @if (! empty($tour->what_to_bring))
                    <div>
                        <h3 class="flex items-center gap-2 font-sans text-base font-semibold text-lagoon-700"><x-icon name="bag" class="size-5" /> Cosa portare</h3>
                        <ul class="mt-3 space-y-2 text-stone">@foreach ($tour->what_to_bring as $b)<li class="flex gap-2"><span class="mt-2.5 size-1.5 shrink-0 rounded-full bg-lagoon-300"></span>{{ $b }}</li>@endforeach</ul>
                    </div>
                @endif
                @if (! empty($tour->important_info))
                    <div>
                        <h3 class="flex items-center gap-2 font-sans text-base font-semibold text-lagoon-700"><x-icon name="info" class="size-5" /> Da sapere</h3>
                        <ul class="mt-3 space-y-2 text-stone">@foreach ($tour->important_info as $b)<li class="flex gap-2"><span class="mt-2.5 size-1.5 shrink-0 rounded-full bg-lagoon-300"></span>{{ $b }}</li>@endforeach</ul>
                    </div>
                @endif
            </div>
        </section>
        @endif

        {{-- ========== F. FAQ ========== --}}
        @if ($tour->faqs->isNotEmpty())
        <section class="mt-14" aria-labelledby="domande" data-reveal>
            <h2 id="domande" class="mb-4 text-3xl text-lagoon-800">Domande frequenti</h2>
            @include('public._faq-list', ['faqs' => $tour->faqs])
        </section>
        @endif

        {{-- ========== G. Reviews ========== --}}
        <section class="mt-14 scroll-mt-28" id="recensioni" aria-labelledby="recensioni-titolo">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 id="recensioni-titolo" class="text-3xl text-lagoon-800">Recensioni</h2>
                @if ($reviewCount)
                    <p class="text-stone"><span class="font-display text-2xl text-lagoon-800">{{ number_format($avgRating, 1, ',', '') }}</span> su 5 · {{ $reviewCount }} {{ $reviewCount === 1 ? 'recensione verificata' : 'recensioni verificate' }}</p>
                @endif
            </div>
            @if ($tour->approvedReviews->isEmpty())
                <p class="mt-4 text-stone">Non ci sono ancora recensioni pubblicate per questa esperienza.</p>
            @else
                <div class="mt-6 grid gap-6 md:grid-cols-2">
                    @foreach ($tour->approvedReviews->take(6) as $review)
                        @include('public.reviews._review', ['review' => $review])
                    @endforeach
                </div>
            @endif
            @include('public.reviews._form', ['action' => route('tours.reviews.store', $tour), 'tour' => $tour])
        </section>
    </div>

    {{-- ========== Sticky booking card (desktop) ========== --}}
    <aside class="hidden lg:block" aria-label="Prenotazione">
        {{-- Scrolls on its own when taller than the screen, so "Prenota ora" is always reachable --}}
        <div data-booking-scroll class="booking-sticky sticky top-24 max-h-[calc(100vh-7rem)] overflow-y-auto overscroll-contain rounded-card pb-1">
            @include('public.tours._booking-form', ['formId' => 'desk'])
        </div>
    </aside>
</div>

{{-- ========== H. Related ========== --}}
@if ($related->isNotEmpty())
<section class="container-site mt-20" aria-labelledby="correlati">
    <h2 id="correlati" class="text-3xl text-lagoon-800">Potrebbero interessarti</h2>
    <div class="m-carousel mt-8 grid gap-7 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
        @foreach ($related as $rel)
            <x-tour-card :tour="$rel" />
        @endforeach
    </div>
</section>
@endif

{{-- ========== Mobile booking bar + bottom sheet ========== --}}
<div class="fixed inset-x-0 bottom-0 z-30 border-t border-mist bg-white px-4 py-3 shadow-[0_-4px_16px_rgba(16,46,50,0.08)] lg:hidden">
    <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="truncate text-xs text-stone" x-text="option ? option.name : @js($tour->title)"></p>
            <p class="font-semibold text-clay-600">
                <template x-if="price !== null && price !== undefined"><span data-flash-price><span x-text="money(price)"></span> <span class="text-xs font-normal text-stone" x-text="basisLabel"></span></span></template>
                <template x-if="price === null || price === undefined"><span>Prezzo su richiesta</span></template>
            </p>
        </div>
        <button type="button" class="btn btn-primary shrink-0 px-5 py-2.5" @click="sheetOpen = true">Prenota ora</button>
    </div>
</div>
<div x-cloak x-show="sheetOpen" class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Prenotazione">
    <div class="absolute inset-0 bg-lagoon-900/40" @click="sheetOpen = false" x-show="sheetOpen" x-transition.opacity></div>
    <div data-booking-scroll class="absolute inset-x-0 bottom-0 max-h-[92vh] overflow-y-auto rounded-t-2xl bg-foam p-4 pb-8" x-show="sheetOpen" x-trap.noscroll="sheetOpen"
         x-transition:enter="transition duration-200" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0" @keydown.escape.window="sheetOpen = false">
        <div class="mb-3 flex justify-end">
            <button type="button" class="inline-flex size-10 items-center justify-center rounded-full bg-white" @click="sheetOpen = false" aria-label="Chiudi"><x-icon name="x" /></button>
        </div>
        @include('public.tours._booking-form', ['formId' => 'mob'])
    </div>
</div>

</div>
@endsection
