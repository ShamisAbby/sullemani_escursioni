@extends('layouts.admin')
@php
    $items = old('items', $section->items());
    $hasItems = in_array($section->key, ['why_us', 'experiences', 'how_it_works']);
    $slides = collect($section->data['slides'] ?? [])->map(fn ($id) => \App\Models\Media::find($id))->filter()
        ->map(fn ($m) => ['id' => $m->id, 'url' => $m->variantUrl('sm'), 'alt' => $m->alt])->values();
    $icons = ['check', 'shield', 'heart', 'chat', 'compass', 'boat', 'leaf', 'binoculars', 'sun', 'users', 'pin', 'calendar', 'flag', 'star'];
@endphp
@section('title', $section->label)
@section('content')
<x-admin.page-header :title="'Homepage: '.$section->label" :back="route('admin.home.index')" />
<form method="POST" action="{{ route('admin.home.update', $section) }}" class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_18rem]">
    @csrf @method('PUT')
    <div class="a-card a-card-pad space-y-5">
        @if ($section->key === 'hero')
            <x-admin.input name="eyebrow" label="Line above the title (optional)" :value="$section->eyebrow" />
        @endif
        <x-admin.input name="title" label="Title" :value="$section->title" />
        <x-admin.textarea name="subtitle" label="Subtitle" :value="$section->subtitle" rows="3" />
        @if (in_array($section->key, ['intro']))
            <x-admin.textarea name="body" label="Text" :value="$section->body" rows="6" />
        @endif

        @if ($section->key === 'hero')
            <x-admin.media-picker name="slides" label="Background images (slider)" :items="$slides" multiple help="If empty, the header shows the logo drawing on a teal background. Landscape photos, at least 2000 px wide." />
            <p class="a-help -mt-3">Each photo's alt text is edited in the media library.</p>
        @endif

        @if ($section->key === 'intro')
            <x-admin.media-picker name="image_id" label="Photo" :media="! empty($section->data['image_id']) ? \App\Models\Media::find($section->data['image_id']) : null"
                help="Shown on the left of this section. If empty, an illustrated Zanzibar beach is used. Landscape photos work best." />
        @endif

        @if (in_array($section->key, ['featured_zanzibar', 'featured_safari']))
            <x-admin.media-picker name="more_image_id" label="Photo for the “see all” card" :media="! empty($section->data['more_image_id']) ? \App\Models\Media::find($section->data['more_image_id']) : null"
                help="Shown behind the “{{ $section->key === 'featured_zanzibar' ? 'Altre escursioni a Zanzibar' : 'Tutti i safari' }}” card when the grid has a free space. If empty, an illustrated {{ $section->key === 'featured_zanzibar' ? 'beach' : 'savanna' }} is used. Portrait or square photos work best." />
        @endif

        @if (in_array($section->key, ['hero', 'intro', 'featured_zanzibar', 'featured_safari']))
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.input name="cta_primary_label" label="Main button – text" :value="$section->data['cta_primary_label'] ?? ''" />
                <x-admin.input name="cta_primary_url" label="Main button – link" :value="$section->data['cta_primary_url'] ?? ''" help="e.g. /escursioni" />
                @if ($section->key === 'hero')
                    <x-admin.input name="cta_secondary_label" label="Second button – text" :value="$section->data['cta_secondary_label'] ?? ''" />
                    <x-admin.input name="cta_secondary_url" label="Second button – link" :value="$section->data['cta_secondary_url'] ?? ''" />
                @endif
            </div>
        @endif

        @if ($hasItems)
            <div x-data="repeater(@js(array_values($items)), { title: '', text: '', icon: 'check', url: '' })">
                <div class="mb-3 flex items-center justify-between"><h2 class="a-h2">Items</h2><button type="button" class="a-btn a-btn-secondary a-btn-sm" @click="add()">Add</button></div>
                <template x-for="(row, i) in rows" :key="row._key">
                    <div class="a-row mb-3 grid gap-3 rounded-md border border-line p-4 sm:grid-cols-[1fr_9rem]">
                        <input class="a-input" :name="`items[${i}][title]`" x-model="row.title" placeholder="Title">
                        <select class="a-input" :name="`items[${i}][icon]`" x-model="row.icon">@foreach ($icons as $ic)<option value="{{ $ic }}">{{ $ic }}</option>@endforeach</select>
                        <textarea class="a-input sm:col-span-2" rows="2" :name="`items[${i}][text]`" x-model="row.text" placeholder="Text"></textarea>
                        @if ($section->key === 'experiences')<input class="a-input sm:col-span-2" :name="`items[${i}][url]`" x-model="row.url" placeholder="Link, e.g. /categorie/escursioni-in-mare">@endif
                        <div class="flex gap-3 text-xs sm:col-span-2"><button type="button" @click="up(i)" class="text-muted">↑ Up</button><button type="button" @click="remove(i)" class="ml-auto text-rose-600">Remove</button></div>
                    </div>
                </template>
            </div>
        @endif

        @if ($section->key === 'faq')
            <fieldset>
                <legend class="a-label">Questions to show (if none are selected, the first 6 are shown)</legend>
                <div class="space-y-1 rounded-md border border-line p-3 text-sm">
                    @forelse ($faqs as $f)
                        <label class="flex items-center gap-2"><input type="checkbox" name="faq_ids[]" value="{{ $f->id }}" @checked(in_array($f->id, $section->data['faq_ids'] ?? [])) class="accent-lagoon-600"> {{ $f->question }}</label>
                    @empty
                        <p class="text-muted">No general FAQs yet. <a href="{{ route('admin.faqs.index') }}" class="a-link">Add them here</a>.</p>
                    @endforelse
                </div>
            </fieldset>
        @endif
    </div>
    <div class="a-card a-card-pad h-fit space-y-4">
        <x-admin.checkbox name="is_visible" label="Section visible" :checked="$section->is_visible" />
        <x-admin.input name="sort_order" type="number" min="0" label="Order" :value="$section->sort_order" />
        <button class="a-btn a-btn-primary w-full">Save</button>
    </div>
</form>
@endsection
