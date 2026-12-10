@extends('layouts.admin')
@section('title', 'Media library')
@section('content')
<x-admin.page-header title="Media library" :subtitle="$items->total().' '.\Illuminate\Support\Str::plural('image', $items->total()).' · automatically resized into three sizes so the website loads faster.'" />

<div class="a-card mb-6" x-data="mediaUploader({ endpoint: @js(route('admin.media.quick-upload')), csrf: @js(csrf_token()) })"
     @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="drop($event)">
    <div class="grid gap-5 p-5 sm:p-6 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
        <label class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed px-6 py-9 text-center transition-colors"
               :class="dragging ? 'border-lagoon-500 bg-lagoon-50' : 'border-line-strong bg-canvas/60 hover:border-lagoon-300 hover:bg-lagoon-50/50'">
            <span class="inline-flex size-12 items-center justify-center rounded-full bg-white text-lagoon-600 shadow-sm ring-1 ring-line"><x-icon name="image" class="size-6" /></span>
            <span class="mt-3 text-sm font-semibold text-slate-900">Drop photos here or <span class="text-lagoon-600 underline underline-offset-2">choose files</span></span>
            <span class="mt-1 text-xs text-muted">JPG, PNG or WebP · as many as you like · large photos are shrunk automatically before upload</span>
            <input type="file" multiple accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pick($event)">
        </label>
        <div class="space-y-4">
            <div>
                <label class="a-label" for="up-alt">Alt text for these images <span class="font-normal text-muted">(optional)</span></label>
                <input id="up-alt" x-model="alt" class="a-input" maxlength="190" placeholder="Describe the photo in Italian">
                <p class="a-help">Used for accessibility and SEO. You can edit it per image later.</p>
            </div>
            <div>
                <label class="a-label" for="up-credit">Credit / licence <span class="font-normal text-muted">(optional)</span></label>
                <input id="up-credit" x-model="credit" class="a-input" maxlength="190" placeholder="e.g. Photo by Sullemani">
            </div>
        </div>
    </div>

    <template x-if="files.length">
        <div class="border-t border-line px-5 py-4 sm:px-6">
            <div class="mb-3 flex items-center justify-between text-sm">
                <p class="font-medium text-slate-800"><span x-text="doneCount"></span> of <span x-text="files.length"></span> uploaded<span x-show="errorCount" class="text-rose-600"> · <span x-text="errorCount"></span> failed</span></p>
                <p class="text-xs text-muted" x-show="!busy && doneCount && !errorCount">Refreshing the library…</p>
                <a href="{{ route('admin.media.index') }}" class="a-link text-xs" x-show="!busy && errorCount">Refresh library</a>
            </div>
            <ul class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                <template x-for="item in files" :key="item.id">
                    <li class="a-row flex items-center gap-3 rounded-lg border border-line bg-white p-2">
                        <img :src="item.thumb" alt="" class="size-12 shrink-0 rounded-md object-cover">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-slate-800" x-text="item.name"></p>
                            <p class="text-xs" :class="item.status === 'error' ? 'text-rose-600' : 'text-muted'">
                                <span x-show="item.status === 'waiting'">Waiting…</span>
                                <span x-show="item.status === 'preparing'">Optimising…</span>
                                <span x-show="item.status === 'uploading'">Uploading <span x-text="item.progress"></span>%</span>
                                <span x-show="item.status === 'done'"><span x-text="kb(item.size)"></span><template x-if="item.finalSize && item.finalSize < item.size"><span> → <span x-text="kb(item.finalSize)"></span></span></template> · uploaded</span>
                                <span x-show="item.status === 'error'" x-text="item.message"></span>
                            </p>
                            <div class="mt-1.5 h-1 overflow-hidden rounded-full bg-canvas" x-show="item.status === 'uploading' || item.status === 'preparing'">
                                <div class="h-full rounded-full bg-lagoon-500 transition-[width] duration-200" :style="`width:${item.status === 'preparing' ? 8 : item.progress}%`"></div>
                            </div>
                        </div>
                        <span class="shrink-0">
                            <span x-show="item.status === 'done'" class="inline-flex size-6 items-center justify-center rounded-full bg-emerald-500 text-white"><x-icon name="check" class="size-3.5" /></span>
                            <button type="button" x-show="item.status === 'error' || item.status === 'waiting'" @click="remove(item)" class="inline-flex size-6 items-center justify-center rounded-full text-muted hover:bg-canvas hover:text-slate-900" aria-label="Remove"><x-icon name="x" class="size-3.5" /></button>
                            <span x-show="item.status === 'uploading' || item.status === 'preparing'" class="a-spinner text-lagoon-600"></span>
                        </span>
                    </li>
                </template>
            </ul>
        </div>
    </template>
</div>

<form method="GET" class="a-filters mb-4 flex flex-wrap gap-2">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search" class="a-input max-w-xs">
    <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="senza_alt" value="1" @checked(request('senza_alt')) class="accent-lagoon-600"> Only without alt text</label>
    <button class="a-btn a-btn-secondary">Filter</button>
</form>

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
    @forelse ($items as $m)
        <div class="a-card overflow-hidden" x-data="{ edit: false }">
            <a href="{{ $m->url() }}" target="_blank"><img src="{{ $m->variantUrl('sm') }}" alt="{{ $m->alt }}" class="aspect-[4/3] w-full animate-pulse bg-slate-100 object-cover" loading="lazy" decoding="async" onload="this.classList.remove('animate-pulse')"></a>
            <div class="p-3 text-xs">
                <p class="truncate font-medium text-slate-800" title="{{ $m->original_name }}">{{ $m->original_name }}</p>
                <p class="text-muted">{{ $m->width }}×{{ $m->height }} · {{ number_format($m->size / 1024, 0, ',', '.') }} KB</p>
                <p class="mt-1 {{ $m->alt ? 'text-slate-600' : 'text-amber-700' }}">{{ $m->alt ?: 'Missing alt text' }}</p>
                <div class="mt-2 flex gap-3">
                    <button type="button" class="a-link" @click="edit = !edit">Edit</button>
                    <form method="POST" action="{{ route('admin.media.destroy', $m) }}" data-confirm="Delete this image?">@csrf @method('DELETE')<button class="text-rose-600 hover:underline">Delete</button></form>
                </div>
                <form x-show="edit" x-cloak method="POST" action="{{ route('admin.media.update', $m) }}" class="mt-3 space-y-2">
                    @csrf @method('PUT')
                    <input name="alt" value="{{ $m->alt }}" placeholder="Alt text" class="a-input text-xs">
                    <input name="title" value="{{ $m->title }}" placeholder="Title" class="a-input text-xs">
                    <input name="credit" value="{{ $m->credit }}" placeholder="Credit / licence" class="a-input text-xs">
                    <button class="a-btn a-btn-primary a-btn-sm">Save</button>
                </form>
            </div>
        </div>
    @empty
        <div class="a-card a-card-pad col-span-full py-12 text-center text-muted">The library is empty. Upload the first tour photos.</div>
    @endforelse
</div>
<div class="mt-8">{{ $items->links() }}</div>
@endsection
