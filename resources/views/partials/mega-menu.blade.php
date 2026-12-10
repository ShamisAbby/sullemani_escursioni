{{--
    "Escursioni" mega menu (desktop). Categories on the left; hovering one shows its tours on the right.
    Expects: $item (menu item), $megaCategories (categories with ->tours loaded).
--}}
@php
    $iconFor = function ($category) {
        $slug = $category->slug;
        return match (true) {
            str_contains($slug, 'safari') => 'binoculars',
            str_contains($slug, 'zanzibar') => 'sun',
            str_contains($slug, 'mare') => 'boat',
            str_contains($slug, 'cultur') => 'compass',
            str_contains($slug, 'natura') => 'leaf',
            default => 'pin',
        };
    };
    $allCount = $megaCategories->flatMap->tours->unique('id')->count();
@endphp
<div x-data="megaMenu()" @mouseenter="enter()" @mouseleave="leave()" @keydown.escape="close(true)" @focusout="focusOut($event)">
    <button type="button" x-ref="trigger" @click="toggle()" :aria-expanded="open" aria-haspopup="true" aria-controls="mega-escursioni"
            class="inline-flex items-center gap-1 whitespace-nowrap rounded-full px-3 py-2 text-[0.95rem] font-medium transition-colors {{ $item->isCurrent() || request()->routeIs('tours.*', 'categories.*') ? 'text-lagoon-600' : 'text-ink hover:text-lagoon-600' }}"
            :class="open && 'text-lagoon-600'">
        {{ $item->label }} <x-icon name="chevron-down" class="size-4 transition-transform duration-200" ::class="open && 'rotate-180'" />
    </button>

    <div id="mega-escursioni" x-cloak x-show="open"
         x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="absolute inset-x-0 top-full pt-3">
        <div class="container-site">
            <div class="mega-panel overflow-hidden rounded-[1.25rem] border border-mist bg-white shadow-2xl shadow-lagoon-900/15">
                <div class="grid grid-cols-[19.5rem_minmax(0,1fr)]">
                    {{-- Left: categories --}}
                    <div class="flex flex-col bg-foam/80 p-6">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-clay-600">Escursioni</p>
                        <p class="mt-1 font-display text-2xl leading-tight text-lagoon-800">Zanzibar &amp; Tanzania</p>
                        <ul class="mt-5 space-y-1" role="list">
                            @foreach ($megaCategories as $i => $category)
                                <li>
                                    <a href="{{ route('categories.show', $category) }}"
                                       @mouseenter="active = {{ $i }}" @focus="active = {{ $i }}"
                                       class="group flex items-center gap-3 rounded-xl px-3 py-2.5 transition-colors duration-150"
                                       :class="active === {{ $i }} ? 'bg-white text-lagoon-800 shadow-sm ring-1 ring-mist' : 'text-ink hover:bg-white/60'">
                                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg transition-colors"
                                              :class="active === {{ $i }} ? 'bg-lagoon-600 text-white' : 'bg-white text-lagoon-600 ring-1 ring-mist'">
                                            <x-icon :name="$iconFor($category)" class="size-[1.1rem]" />
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-[0.95rem] font-semibold">{{ $category->name }}</span>
                                            <span class="block text-xs text-stone">{{ $category->tours->count() }} {{ $category->tours->count() === 1 ? 'esperienza' : 'esperienze' }}</span>
                                        </span>
                                        <x-icon name="chevron-right" class="size-4 shrink-0 transition-transform duration-200" ::class="active === {{ $i }} ? 'translate-x-0.5 text-lagoon-600' : 'text-stone/50'" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <div class="mt-auto pt-6">
                            <a href="{{ route('tours.index') }}" class="btn btn-primary w-full py-2.5 text-[0.95rem]">Esplora tutte le escursioni</a>
                            <p class="mt-3 text-center text-xs text-stone">{{ $allCount }} esperienze · <a href="{{ route('quote') }}" class="font-medium text-lagoon-600 hover:underline">tour su misura</a></p>
                        </div>
                    </div>

                    {{-- Right: tours of the active category --}}
                    <div class="relative flex min-h-[26rem] flex-col p-7">
                        @foreach ($megaCategories as $i => $category)
                            @php $tours = $category->tours->take(6); $icon = $iconFor($category); @endphp
                            <section x-show="active === {{ $i }}" @if ($i !== 0) x-cloak @endif
                                     x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-x-2" x-transition:enter-end="opacity-100 translate-x-0"
                                     class="mega-section" aria-label="{{ $category->name }}">
                                <div class="flex items-end justify-between gap-6 border-b border-mist pb-4">
                                    <div class="min-w-0">
                                        <h2 class="font-display text-[1.6rem] uppercase leading-none tracking-wide text-lagoon-800">{{ $category->name }}</h2>
                                        @if ($category->summary)<p class="mt-2 line-clamp-1 text-sm text-stone">{{ $category->summary }}</p>@endif
                                    </div>
                                    <a href="{{ route('categories.show', $category) }}" class="group inline-flex shrink-0 items-center gap-1.5 text-sm font-semibold text-lagoon-600 hover:text-lagoon-800">
                                        Vedi tutte ({{ $category->tours->count() }}) <x-icon name="arrow-right" class="size-4 transition-transform group-hover:translate-x-0.5" />
                                    </a>
                                </div>
                                <ul class="mb-6 mt-5 grid grid-cols-2 gap-x-6 gap-y-3 xl:grid-cols-3" role="list">
                                    @foreach ($tours as $n => $tour)
                                        <li class="mega-item" style="--n: {{ $n }}">
                                            <a href="{{ route('tours.show', $tour) }}" class="group flex items-center gap-4 rounded-xl p-2 transition-colors duration-150 hover:bg-foam">
                                                <span class="relative size-[4.75rem] shrink-0 overflow-hidden rounded-lg bg-lagoon-100">
                                                    @if ($tour->featuredImage)
                                                        <img src="{{ $tour->featuredImage->variantUrl('sm') }}" alt="" loading="lazy" class="size-full object-cover transition-transform duration-500 group-hover:scale-110">
                                                    @else
                                                        <span class="flex size-full items-center justify-center bg-gradient-to-br from-lagoon-100 via-lagoon-200 to-lagoon-300 text-lagoon-700 transition-transform duration-500 group-hover:scale-110">
                                                            <x-icon :name="$icon" class="size-7 opacity-80" />
                                                        </span>
                                                    @endif
                                                </span>
                                                <span class="min-w-0">
                                                    <span class="line-clamp-2 font-display text-[1.02rem] leading-snug text-lagoon-800 transition-colors group-hover:text-lagoon-600">{{ $tour->title }}</span>
                                                    <span class="mt-1 flex flex-wrap items-center gap-x-2 text-[0.8rem] text-stone">
                                                        @if ($tour->destination)<span class="inline-flex items-center gap-1"><x-icon name="pin" class="size-3.5" />{{ $tour->destination->name }}</span>@endif
                                                        @if ($tour->durationText())<span class="inline-flex items-center gap-1"><x-icon name="clock" class="size-3.5" />{{ $tour->durationText() }}</span>@endif
                                                    </span>
                                                </span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </section>
                        @endforeach

                        <div class="mt-auto flex items-center justify-between gap-4 rounded-xl bg-clay-50 px-5 py-4">
                            <div class="flex items-center gap-3">
                                <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-white text-clay-600 ring-1 ring-clay-100"><x-icon name="compass" class="size-5" /></span>
                                <p class="text-sm text-ink"><span class="font-semibold">Non sai quale scegliere?</span> <span class="text-stone">Raccontaci le tue date e ti consigliamo l’escursione giusta.</span></p>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                @if (! empty($whatsappUrl))
                                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn btn-whatsapp px-4 py-2 text-sm"><x-icon name="whatsapp" class="size-4" /> WhatsApp</a>
                                @endif
                                <a href="{{ route('quote') }}" class="btn btn-outline px-4 py-2 text-sm">Chiedi un consiglio</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
