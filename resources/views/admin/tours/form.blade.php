@extends('layouts.admin')
@php
    use App\Support\TextList;
    $isNew = ! $tour->exists;

    $optionsRows = old('options', $tour->exists ? $tour->options->map(fn ($o) => [
        'id' => $o->id, 'name' => $o->name, 'description' => $o->description, 'duration_label' => $o->duration_label,
        'price' => $o->price, 'price_basis' => $o->price_basis?->value, 'child_price' => $o->child_price,
        'group_prices' => \App\Support\GroupPrices::toText($o->group_prices),
        'min_participants' => $o->min_participants, 'max_participants' => $o->max_participants,
        'included' => TextList::toText($o->included), 'availability_info' => $o->availability_info,
        'is_default' => $o->is_default, 'is_active' => $o->is_active,
    ])->all() : []);
    $itineraryRows = old('itinerary', $tour->exists ? $tour->itinerary->map->only(['day_number', 'time_label', 'title', 'description', 'location', 'duration_label'])->all() : []);
    $inclusionRows = old('inclusions', $tour->exists ? $tour->inclusions->map(fn ($i) => ['type' => $i->type, 'text' => $i->text, 'needs_review' => $i->needs_review])->all() : []);
    $faqRows = old('faqs', $tour->exists ? $tour->faqs->map(fn ($f) => ['question' => $f->question, 'answer' => $f->answer, 'is_published' => $f->is_published])->all() : []);
    $galleryItems = old('gallery')
        ? collect(old('gallery'))->map(fn ($g) => ($m = \App\Models\Media::find($g['media_id'] ?? 0)) ? ['id' => $m->id, 'url' => $m->variantUrl('sm'), 'alt' => $g['alt'] ?? ''] : null)->filter()->values()
        : ($tour->exists ? $tour->images->filter(fn ($i) => $i->media)->map(fn ($i) => ['id' => $i->media_id, 'url' => $i->media->variantUrl('sm'), 'alt' => $i->alt])->values() : collect());

    // Checkbox values coming back from old() are "0"/"1" strings: normalise them for Alpine.
    $bools = fn (array $rows, array $keys) => array_map(function ($r) use ($keys) {
        foreach ($keys as $k) { $r[$k] = filter_var($r[$k] ?? false, FILTER_VALIDATE_BOOLEAN); }
        return $r;
    }, array_values($rows));
    $optionsRows = $bools($optionsRows, ['is_default', 'is_active']);
    $inclusionRows = $bools($inclusionRows, ['needs_review']);
    $faqRows = $bools($faqRows, ['is_published']);

    $selectedCategories = array_map('intval', old('categories', $tour->exists ? $tour->categories->pluck('id')->all() : []));
    $selectedDestinations = array_map('intval', old('destinations', $tour->exists ? $tour->destinations->pluck('id')->all() : []));
    $selectedRelated = array_map('intval', old('related', $tour->exists ? $tour->related->pluck('id')->all() : []));
    $tabs = ['contenuti' => 'Content', 'pratico' => 'Practical info', 'prezzi' => 'Prices & options', 'itinerario' => 'Itinerary', 'servizi' => 'Included / excluded', 'faq' => 'FAQ', 'galleria' => 'Photos', 'collegamenti' => 'Links', 'seo' => 'SEO'];
@endphp
@section('title', $isNew ? 'New tour' : $tour->title)
@section('content')
<x-admin.page-header :title="$isNew ? 'New tour' : $tour->title" :back="route('admin.tours.index')">
    <x-slot:actions>
        @unless ($isNew)
            <a href="{{ route('admin.tours.preview', $tour) }}" target="_blank" class="a-btn a-btn-secondary">Preview</a>
        @endunless
        <button form="tour-form" class="a-btn a-btn-primary">Save</button>
    </x-slot:actions>
</x-admin.page-header>

@if ($tour->review_notes)
    <div class="mb-5 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <p class="font-semibold">Information to verify with the owner</p>
        <div class="mt-1 whitespace-pre-line">{{ $tour->review_notes }}</div>
    </div>
@endif

<form id="tour-form" method="POST" action="{{ $isNew ? route('admin.tours.store') : route('admin.tours.update', $tour) }}" x-data="{ tab: 'contenuti' }">
    @csrf
    @unless ($isNew) @method('PUT') @endunless

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_18rem]">
        <div class="min-w-0">
            <div class="mb-4 flex gap-1 overflow-x-auto border-b border-line">
                @foreach ($tabs as $key => $label)
                    <button type="button" @click="tab = '{{ $key }}'" class="a-tab whitespace-nowrap border-b-2 px-3 py-2 text-sm font-medium" :class="tab === '{{ $key }}' ? 'border-lagoon-600 text-lagoon-700' : 'border-transparent text-muted hover:text-slate-800'">{{ $label }}</button>
                @endforeach
            </div>

            {{-- Contenuti --}}
            <div x-show="tab === 'contenuti'" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" class="a-card a-card-pad space-y-5">
                <x-admin.input name="title" label="Title (Italian)" :value="$tour->title" required maxlength="190" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin.input name="slug" label="URL (slug)" :value="$tour->slug" help="Leave empty to generate it from the title. If you change the slug of a published tour, the old link is redirected automatically." />
                    <x-admin.input name="tagline" label="Subtitle" :value="$tour->tagline" maxlength="190" />
                </div>
                <x-admin.textarea name="summary" label="Short description (cards and previews)" :value="$tour->summary" rows="3" maxlength="600" help="2–3 sentences. Shown on tour cards and used as the SEO description when that field is empty." />
                <x-admin.rich-text name="overview" label="Full description" :value="$tour->overview" placeholder="Describe the excursion for guests (in Italian)…" />
                <x-admin.textarea name="highlights" label="Highlights (one per line)" :value="TextList::toText($tour->highlights)" rows="5" />
                <x-admin.textarea name="activities" label="Activities (one per line)" :value="TextList::toText($tour->activities)" rows="4" help="e.g. snorkeling, swimming, guided visit. Used internally to link related tours." />
            </div>

            {{-- Info pratiche --}}
            <div x-show="tab === 'pratico'" x-cloak x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" class="a-card a-card-pad space-y-5">
                <div class="grid gap-5 sm:grid-cols-3">
                    <x-admin.input name="duration_value" type="number" step="0.5" min="0" label="Duration (number)" :value="$tour->duration_value" />
                    <x-admin.select name="duration_unit" label="Unit" :options="['hours' => 'Hours', 'days' => 'Days']" :value="$tour->duration_unit" placeholder="—" />
                    <x-admin.input name="duration_label" label="Duration as text" :value="$tour->duration_label" help="Takes priority, e.g. «Giornata intera» or «5 giorni / 4 notti»." />
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin.textarea name="departure_info" label="Departure" :value="$tour->departure_info" rows="2" />
                    <x-admin.textarea name="return_info" label="Return" :value="$tour->return_info" rows="2" />
                    <x-admin.textarea name="meeting_point" label="Meeting point / pick-up" :value="$tour->meeting_point" rows="2" />
                    <x-admin.textarea name="availability_info" label="Availability" :value="$tour->availability_info" rows="2" help="e.g. every day, only at low tide…" />
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin.textarea name="what_to_bring" label="What to bring (one per line)" :value="TextList::toText($tour->what_to_bring)" rows="5" />
                    <x-admin.textarea name="important_info" label="Important information (one per line)" :value="TextList::toText($tour->important_info)" rows="5" />
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin.input name="min_participants" type="number" min="1" label="Minimum participants" :value="$tour->min_participants" />
                    <x-admin.input name="max_participants" type="number" min="1" label="Maximum participants" :value="$tour->max_participants" />
                </div>
            </div>

            {{-- Prezzi e opzioni --}}
            <div x-show="tab === 'prezzi'" x-cloak x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-5">
                <div class="a-card a-card-pad space-y-5">
                    <p class="rounded-md bg-canvas px-3 py-2 text-sm text-slate-600">Leave the price empty to show «Prezzo su richiesta» (price on request). Don't enter unconfirmed estimates: the website never shows a price of zero.</p>
                    <div class="grid gap-5 sm:grid-cols-3">
                        <x-admin.input name="price" type="number" step="0.01" min="0" label="Base price" :value="$tour->price" />
                        <x-admin.select name="currency" label="Currency" :options="$currencies" :value="$tour->currency" required />
                        <x-admin.select name="price_basis" label="Price is" :options="$priceBases" :value="$tour->price_basis" placeholder="—" />
                    </div>
                    <div class="grid gap-5 sm:grid-cols-3">
                        <x-admin.input name="child_price" type="number" step="0.01" min="0" label="Child price" :value="$tour->child_price" />
                        <x-admin.input name="child_price_note" label="Child note (Italian)" :value="$tour->child_price_note" class="sm:col-span-2" help="e.g. «Bambini sotto i 4 anni gratis» (only if confirmed)." />
                    </div>
                    <x-admin.input name="price_note" label="Price note (Italian)" :value="$tour->price_note" help="e.g. supplements or special conditions." />
                    <x-admin.textarea name="group_prices" label="Price by group size (optional)" rows="4" :value="\App\Support\GroupPrices::toText($tour->group_prices)" placeholder="2 = 2250&#10;3 = 3300&#10;4 = 3700"
                        help="TOTAL price for the whole group, one line per group size: «people = total». The website shows a table and the booking total uses the matching row. Group sizes not listed show «price on request». Children count as people. The base price above is then not used." />
                </div>

                <div class="a-card a-card-pad" x-data="repeater(@js(array_values($optionsRows)), { id: null, name: '', description: '', duration_label: '', price: '', price_basis: '', child_price: '', group_prices: '', min_participants: '', max_participants: '', included: '', availability_info: '', is_default: false, is_active: true })">
                    <div class="mb-4 flex items-center justify-between">
                        <div><h2 class="a-h2">Package options</h2><p class="text-xs text-muted">e.g. with/without lunch, 1 day / 3 days. An option's price replaces the base price.</p></div>
                        <button type="button" class="a-btn a-btn-secondary a-btn-sm" @click="add()">Add option</button>
                    </div>
                    <template x-for="(row, i) in rows" :key="row._key">
                        <div class="a-row mb-4 rounded-md border border-line p-4">
                            <input type="hidden" :name="`options[${i}][id]`" :value="row.id ?? ''">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="sm:col-span-2"><label class="a-label">Name</label><input class="a-input" :name="`options[${i}][name]`" x-model="row.name" maxlength="190"></div>
                                <div class="sm:col-span-2"><label class="a-label">Description</label><textarea class="a-input" rows="2" :name="`options[${i}][description]`" x-model="row.description"></textarea></div>
                                <div><label class="a-label">Duration</label><input class="a-input" :name="`options[${i}][duration_label]`" x-model="row.duration_label"></div>
                                <div><label class="a-label">Price</label><input type="number" step="0.01" min="0" class="a-input" :name="`options[${i}][price]`" x-model="row.price"></div>
                                <div><label class="a-label">Price is</label>
                                    <select class="a-input" :name="`options[${i}][price_basis]`" x-model="row.price_basis"><option value="">Same as tour</option>@foreach ($priceBases as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
                                <div><label class="a-label">Child price</label><input type="number" step="0.01" min="0" class="a-input" :name="`options[${i}][child_price]`" x-model="row.child_price"></div>
                                <div class="sm:col-span-2"><label class="a-label">Price by group size <span class="font-normal text-muted">(optional – total per group, one line each: «2 = 2250»)</span></label><textarea class="a-input font-mono text-sm" rows="3" :name="`options[${i}][group_prices]`" x-model="row.group_prices" placeholder="2 = 1150"></textarea></div>
                                <div><label class="a-label">Min. participants</label><input type="number" min="1" class="a-input" :name="`options[${i}][min_participants]`" x-model="row.min_participants"></div>
                                <div><label class="a-label">Max. participants</label><input type="number" min="1" class="a-input" :name="`options[${i}][max_participants]`" x-model="row.max_participants"></div>
                                <div class="sm:col-span-2"><label class="a-label">Services specific to this option (one per line)</label><textarea class="a-input" rows="2" :name="`options[${i}][included]`" x-model="row.included"></textarea></div>
                                <div class="sm:col-span-2"><label class="a-label">Availability</label><input class="a-input" :name="`options[${i}][availability_info]`" x-model="row.availability_info"></div>
                            </div>
                            <div class="mt-3 flex flex-wrap items-center gap-4 text-sm">
                                <label class="inline-flex items-center gap-2"><input type="hidden" :name="`options[${i}][is_active]`" value="0"><input type="checkbox" value="1" :name="`options[${i}][is_active]`" x-model="row.is_active" class="accent-lagoon-600"> Active</label>
                                <label class="inline-flex items-center gap-2"><input type="hidden" :name="`options[${i}][is_default]`" value="0"><input type="checkbox" value="1" :name="`options[${i}][is_default]`" x-model="row.is_default" class="accent-lagoon-600"> Pre-selected</label>
                                <span class="ml-auto flex gap-3 text-xs"><button type="button" @click="up(i)" class="text-muted">↑</button><button type="button" @click="down(i)" class="text-muted">↓</button><button type="button" @click="remove(i)" class="text-rose-600">Remove</button></span>
                            </div>
                        </div>
                    </template>
                    <p x-show="!rows.length" class="text-sm text-muted">No options: the tour is booked with the base details.</p>
                </div>
            </div>

            {{-- Itinerario --}}
            <div x-show="tab === 'itinerario'" x-cloak x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" class="a-card a-card-pad" x-data="repeater(@js(array_values($itineraryRows)), { day_number: '', time_label: '', title: '', description: '', location: '', duration_label: '' })">
                <div class="mb-4 flex items-center justify-between">
                    <div><h2 class="a-h2">Itinerary</h2><p class="text-xs text-muted">Only enter times if confirmed. For multi-day tours use the «Day» field.</p></div>
                    <button type="button" class="a-btn a-btn-secondary a-btn-sm" @click="add()">Add stop</button>
                </div>
                <template x-for="(row, i) in rows" :key="row._key">
                    <div class="a-row mb-3 grid gap-3 rounded-md border border-line p-4 sm:grid-cols-6">
                        <div><label class="a-label">Day</label><input type="number" min="1" class="a-input" :name="`itinerary[${i}][day_number]`" x-model="row.day_number"></div>
                        <div><label class="a-label">Time</label><input class="a-input" :name="`itinerary[${i}][time_label]`" x-model="row.time_label" placeholder="e.g. 08:30"></div>
                        <div class="sm:col-span-4"><label class="a-label">Title</label><input class="a-input" :name="`itinerary[${i}][title]`" x-model="row.title"></div>
                        <div class="sm:col-span-3"><label class="a-label">Place</label><input class="a-input" :name="`itinerary[${i}][location]`" x-model="row.location"></div>
                        <div class="sm:col-span-3"><label class="a-label">Duration</label><input class="a-input" :name="`itinerary[${i}][duration_label]`" x-model="row.duration_label"></div>
                        <div class="sm:col-span-6"><label class="a-label">Description</label><textarea class="a-input" rows="2" :name="`itinerary[${i}][description]`" x-model="row.description"></textarea></div>
                        <div class="flex gap-3 text-xs sm:col-span-6"><button type="button" @click="up(i)" class="text-muted">↑ Up</button><button type="button" @click="down(i)" class="text-muted">↓ Down</button><button type="button" @click="remove(i)" class="ml-auto text-rose-600">Remove</button></div>
                    </div>
                </template>
            </div>

            {{-- Servizi --}}
            <div x-show="tab === 'servizi'" x-cloak x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" class="a-card a-card-pad" x-data="repeater(@js(array_values($inclusionRows)), { type: 'included', text: '', needs_review: false })">
                <div class="mb-4 flex items-center justify-between">
                    <div><h2 class="a-h2">Included and excluded services</h2><p class="text-xs text-muted">Items marked «to confirm» stay here for the team but are <strong>not</strong> shown on the website or in the PDF.</p></div>
                    <button type="button" class="a-btn a-btn-secondary a-btn-sm" @click="add()">Add item</button>
                </div>
                <template x-for="(row, i) in rows" :key="row._key">
                    <div class="a-row mb-2 flex flex-wrap items-center gap-2 rounded-md border p-2 transition-colors" :class="row.needs_review ? 'border-amber-300 bg-amber-50/60' : 'border-line'">
                        <select class="a-input w-32" :name="`inclusions[${i}][type]`" x-model="row.type"><option value="included">Included</option><option value="excluded">Excluded</option></select>
                        <input class="a-input min-w-[12rem] flex-1" :name="`inclusions[${i}][text]`" x-model="row.text">
                        <label class="inline-flex items-center gap-1.5 text-xs"><input type="hidden" :name="`inclusions[${i}][needs_review]`" value="0"><input type="checkbox" value="1" :name="`inclusions[${i}][needs_review]`" x-model="row.needs_review" class="accent-amber-600"> To confirm</label>
                        <button type="button" @click="up(i)" class="text-xs text-muted">↑</button>
                        <button type="button" @click="remove(i)" class="text-xs text-rose-600">✕</button>
                    </div>
                </template>
            </div>

            {{-- FAQ --}}
            <div x-show="tab === 'faq'" x-cloak x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" class="a-card a-card-pad" x-data="repeater(@js(array_values($faqRows)), { question: '', answer: '', is_published: true })">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="a-h2">Tour FAQs</h2>
                    <button type="button" class="a-btn a-btn-secondary a-btn-sm" @click="add()">Add question</button>
                </div>
                <template x-for="(row, i) in rows" :key="row._key">
                    <div class="a-row mb-3 space-y-2 rounded-md border border-line p-4">
                        <input class="a-input" :name="`faqs[${i}][question]`" x-model="row.question" placeholder="Question">
                        <textarea class="a-input" rows="3" :name="`faqs[${i}][answer]`" x-model="row.answer" placeholder="Answer"></textarea>
                        <div class="flex items-center gap-4 text-xs">
                            <label class="inline-flex items-center gap-1.5"><input type="hidden" :name="`faqs[${i}][is_published]`" value="0"><input type="checkbox" value="1" :name="`faqs[${i}][is_published]`" x-model="row.is_published" class="accent-lagoon-600"> Published</label>
                            <button type="button" @click="up(i)" class="text-muted">↑ Up</button>
                            <button type="button" @click="remove(i)" class="ml-auto text-rose-600">Remove</button>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Foto --}}
            <div x-show="tab === 'galleria'" x-cloak x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" class="a-card a-card-pad space-y-6">
                <x-admin.media-picker name="featured_image_id" label="Main photo" :media="$tour->featuredImage" help="Used on cards and as the first gallery photo. Landscape, at least 1600 px wide." />
                <x-admin.media-picker name="gallery" label="Gallery" :items="$galleryItems" multiple help="Add several photos and write alt text (in Italian) describing each one." />
            </div>

            {{-- Collegamenti --}}
            <div x-show="tab === 'collegamenti'" x-cloak x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" class="a-card a-card-pad space-y-5">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin.select name="category_id" label="Main category" :options="$categories->pluck('name', 'id')->all()" :value="$tour->category_id" placeholder="—" />
                    <x-admin.select name="destination_id" label="Main destination" :options="$destinations->pluck('name', 'id')->all()" :value="$tour->destination_id" placeholder="—" />
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <fieldset><legend class="a-label">Also show in categories</legend>
                        <div class="max-h-48 space-y-1 overflow-y-auto rounded-md border border-line p-3 text-sm">
                            @foreach ($categories as $c)<label class="flex items-center gap-2"><input type="checkbox" name="categories[]" value="{{ $c->id }}" @checked(in_array($c->id, $selectedCategories)) class="accent-lagoon-600"> {{ $c->name }}</label>@endforeach
                        </div>
                    </fieldset>
                    <fieldset><legend class="a-label">Other destinations visited</legend>
                        <div class="max-h-48 space-y-1 overflow-y-auto rounded-md border border-line p-3 text-sm">
                            @foreach ($destinations as $d)<label class="flex items-center gap-2"><input type="checkbox" name="destinations[]" value="{{ $d->id }}" @checked(in_array($d->id, $selectedDestinations)) class="accent-lagoon-600"> {{ $d->name }}</label>@endforeach
                        </div>
                    </fieldset>
                </div>
                <fieldset><legend class="a-label">Related tours (chosen manually)</legend>
                    <p class="a-help mb-2">If you choose fewer than three, the website adds tours from the same category or destination.</p>
                    <div class="grid max-h-56 gap-1 overflow-y-auto rounded-md border border-line p-3 text-sm sm:grid-cols-2">
                        @foreach ($allTours as $t)<label class="flex items-center gap-2"><input type="checkbox" name="related[]" value="{{ $t->id }}" @checked(in_array($t->id, $selectedRelated)) class="accent-lagoon-600"> {{ $t->title }}</label>@endforeach
                    </div>
                </fieldset>
            </div>

            {{-- SEO --}}
            <div x-show="tab === 'seo'" x-cloak x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" class="a-card a-card-pad space-y-5" x-data="{ t: @js(old('seo_title', $tour->seo_title) ?? ''), d: @js(old('seo_description', $tour->seo_description) ?? '') }">
                <div>
                    <x-admin.input name="seo_title" label="SEO title" :value="$tour->seo_title" maxlength="190" x-model="t" />
                    <p class="a-help"><span x-text="t.length"></span> characters · 50–60 recommended. If empty, the tour title is used.</p>
                </div>
                <div>
                    <x-admin.textarea name="seo_description" label="Meta description" :value="$tour->seo_description" rows="3" maxlength="320" x-model="d" />
                    <p class="a-help"><span x-text="d.length"></span> characters · 140–160 recommended.</p>
                </div>
                <x-admin.textarea name="seo_keywords" label="Target searches (internal)" :value="$tour->seo_keywords" rows="3" help="Search phrases the page is written for. They are not printed as meta keywords: they guide the team when writing content." />
                <x-admin.media-picker name="og_image_id" label="Social sharing image" :media="$tour->ogImage" help="Optional: if empty, the main photo is used. Ideal size 1200 × 630 px." />
            </div>
        </div>

        {{-- Side panel --}}
        <div class="space-y-4">
            <div class="a-card a-card-pad space-y-4">
                <x-admin.select name="status" label="Status" :options="$statuses" :value="$tour->status" required />
                <x-admin.checkbox name="is_featured" label="Featured on homepage" :checked="$tour->is_featured" />
                <x-admin.checkbox name="is_private_available" label="Available as a private tour" :checked="$tour->is_private_available" help="Shown on the «Tour privati» page. Only tick if confirmed." />
                <x-admin.input name="sort_order" type="number" min="0" label="Order" :value="$tour->sort_order ?? 0" help="Lower numbers appear first." />
                <button class="a-btn a-btn-primary w-full">Save</button>
            </div>
            <div class="a-card a-card-pad space-y-4">
                <x-admin.input name="source_ref" label="Source reference" :value="$tour->source_ref" help="e.g. «PDF tour n. 7»." />
                <x-admin.textarea name="review_notes" label="Notes to verify (team only)" :value="$tour->review_notes" rows="6" help="Clear this field once everything is confirmed." />
            </div>
            @unless ($isNew)
                <p class="px-1 text-xs text-muted">Last updated: {{ $tour->updated_at->format('d/m/Y H:i') }}</p>
            @endunless
        </div>
    </div>
</form>
<div class="a-savebar fixed inset-x-0 z-20 border-t border-line bg-white/95 px-4 py-2.5 backdrop-blur lg:hidden">
    <div class="mx-auto flex max-w-md items-center gap-2">
        <span class="flex-1 truncate text-xs text-muted">{{ $isNew ? 'New tour' : \Illuminate\Support\Str::limit($tour->title, 40) }}</span>
        <button form="tour-form" class="a-btn a-btn-primary px-6">Save</button>
    </div>
</div>

@endsection
