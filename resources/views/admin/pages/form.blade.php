@extends('layouts.admin')
@php $isSystem = $page->template === 'system'; @endphp
@section('title', $page->exists ? $page->title : 'New page')
@section('content')
<x-admin.page-header :title="$page->exists ? $page->title : 'New page'" :back="route('admin.pages.index')" />
@if ($page->review_notes)
    <div class="mb-5 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"><p class="font-semibold">To complete</p><div class="mt-1 whitespace-pre-line">{{ $page->review_notes }}</div></div>
@endif
@if ($isSystem)
    <div class="mb-5 rounded-md border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">This is a system page (/{{ $page->slug }}): here you edit its title, introduction, texts and SEO. Its address and behaviour stay fixed.</div>
@endif
<form id="page-form" method="POST" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}" class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_18rem]">
    @csrf @if ($page->exists) @method('PUT') @endif
    <div class="a-card a-card-pad space-y-5">
        <x-admin.input name="title" label="Title" :value="$page->title" required />
        @unless ($isSystem)
            <x-admin.input name="slug" label="URL (slug)" :value="$page->slug" help="Leave empty to generate it from the title." />
        @endunless
        <x-admin.textarea name="excerpt" label="Introduction" :value="$page->excerpt" rows="3" />
        <x-admin.rich-text name="body" label="Content" :value="$page->body" min-height="22rem" placeholder="Write the page content (in Italian)…" />
        <x-admin.media-picker name="hero_image_id" label="Header image (optional)" :media="$page->heroImage" />
        <div x-data="{ tpl: @js(old('template', $page->template ?: 'default')) }" @change.window="if ($event.target.name === 'template') tpl = $event.target.value" x-show="tpl === 'about'" x-cloak class="space-y-4 rounded-xl border border-line bg-canvas/60 p-5">
            <h2 class="a-h2 flex items-center gap-2"><x-icon name="users" class="size-4 text-lagoon-600" /> Team photo</h2>
            <x-admin.media-picker name="team_image_id" label="Photo of you / your team" :media="$page->teamImage"
                help="Shown next to the «Chi siamo» text. Portrait (vertical) photos work best. If empty, an illustration is shown." />
            <x-admin.input name="team_caption" label="Caption (optional)" :value="$page->team_caption" help="e.g. «Sullemani con il nostro team a Stone Town». Shown on the photo." />
        </div>
        <div class="border-t border-line pt-5 space-y-4">
            <h2 class="a-h2">SEO</h2>
            <x-admin.input name="seo_title" label="SEO title" :value="$page->seo_title" />
            <x-admin.textarea name="seo_description" label="Meta description" :value="$page->seo_description" rows="2" />
            <x-admin.media-picker name="og_image_id" label="Social sharing image" :media="$page->ogImage" />
        </div>
    </div>
    <div class="space-y-4">
        <div class="a-card a-card-pad space-y-4">
            <x-admin.select name="status" label="Status" :options="\App\Enums\ContentStatus::options()" :value="$page->status" required />
            @if ($isSystem)
                <input type="hidden" name="template" value="system">
            @else
                <x-admin.select name="template" label="Type" :options="\Illuminate\Support\Arr::except(\App\Models\Page::TEMPLATES, 'system')" :value="$page->template" required />
                <x-admin.checkbox name="show_in_footer" label="Link in footer" :checked="$page->show_in_footer" />
            @endif
            <x-admin.input name="sort_order" type="number" min="0" label="Order" :value="$page->sort_order ?? 0" />
            <button class="a-btn a-btn-primary w-full">Save</button>
        </div>
        <div class="a-card a-card-pad">
            <x-admin.textarea name="review_notes" label="Notes on what to complete (team only)" :value="$page->review_notes" rows="5" help="Clear this when the page is ready." />
        </div>
    </div>
</form>
<div class="a-savebar fixed inset-x-0 z-20 border-t border-line bg-white/95 px-4 py-2.5 backdrop-blur lg:hidden">
    <div class="mx-auto flex max-w-md items-center gap-2">
        <span class="flex-1 truncate text-xs text-muted">{{ $page->exists ? $page->title : 'New page' }}</span>
        <button form="page-form" class="a-btn a-btn-primary px-6">Save</button>
    </div>
</div>

@endsection
