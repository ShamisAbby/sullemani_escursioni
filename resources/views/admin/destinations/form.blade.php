@extends('layouts.admin')
@section('title', $item->exists ? $item->name : 'New destination')
@section('content')
<x-admin.page-header :title="$item->exists ? $item->name : 'New destination'" :back="route('admin.destinations.index')" />
<form method="POST" action="{{ $item->exists ? route('admin.destinations.update', $item) : route('admin.destinations.store') }}" class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_18rem]">
    @csrf @if ($item->exists) @method('PUT') @endif
    <div class="a-card a-card-pad space-y-5">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-admin.input name="name" label="Name" :value="$item->name" required />
            <x-admin.input name="slug" label="URL (slug)" :value="$item->slug" help="Leave empty to generate it from the name." />
        </div>
        @if ('destinations' === 'destinations')
            <x-admin.select name="region" label="Area" :options="\App\Models\Destination::REGIONS_EN" :value="$item->region" required />
        @endif
        <x-admin.textarea name="summary" label="Short introduction" :value="$item->summary" rows="3" />
        <x-admin.rich-text name="description" label="Description" :value="$item->description" placeholder="Describe this destination (in Italian)…" />
        <x-admin.media-picker name="image_id" label="Image" :media="$item->image" />
        <div class="border-t border-line pt-5">
            <h2 class="a-h2 mb-3">SEO</h2>
            <div class="space-y-4">
                <x-admin.input name="seo_title" label="SEO title" :value="$item->seo_title" maxlength="190" />
                <x-admin.textarea name="seo_description" label="Meta description" :value="$item->seo_description" rows="2" maxlength="320" />
                <x-admin.media-picker name="og_image_id" label="Social sharing image" :media="$item->ogImage" />
            </div>
        </div>
    </div>
    <div class="space-y-4">
        <div class="a-card a-card-pad space-y-4">
            <x-admin.checkbox name="is_published" label="Published" :checked="$item->is_published" />
            @if ('destinations' === 'categories')
                <x-admin.checkbox name="show_in_menu" label="Show on homepage" :checked="$item->show_in_menu ?? true" />
            @endif
            <x-admin.input name="sort_order" type="number" min="0" label="Order" :value="$item->sort_order ?? 0" />
            <button class="a-btn a-btn-primary w-full">Save</button>
        </div>
    </div>
</form>
@endsection
