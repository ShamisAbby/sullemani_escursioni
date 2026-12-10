{{--
  Image picker linked to the media library.
  Single: posts <name> = media id. Multiple (gallery): posts <name>[i][media_id] and <name>[i][alt].
--}}
@props(['name', 'label' => null, 'media' => null, 'items' => null, 'multiple' => false, 'help' => null])
@php
    if ($multiple) {
        $selected = collect($items ?? [])->map(fn ($i) => ['id' => $i['id'], 'url' => $i['url'], 'alt' => $i['alt'] ?? ''])->values();
    } else {
        $oldId = old($name);
        $m = $oldId ? \App\Models\Media::find($oldId) : $media;
        $selected = $m ? [['id' => $m->id, 'url' => $m->variantUrl('sm'), 'alt' => $m->alt]] : [];
    }
@endphp
<div {{ $attributes->merge(['class' => '']) }} x-data="mediaPicker({ multiple: @js($multiple), selected: @js($selected), endpoint: @js(route('admin.media.picker')), uploadEndpoint: @js(route('admin.media.quick-upload')) })">
    @if ($label)<span class="a-label">{{ $label }}</span>@endif

    @if ($multiple)
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            <template x-for="(item, i) in selected" :key="item.id">
                <div class="a-row rounded-md border border-slate-200 bg-white p-2">
                    <img :src="item.url" alt="" class="aspect-[4/3] w-full rounded object-cover">
                    <input type="hidden" :name="`{{ $name }}[${i}][media_id]`" :value="item.id">
                    <input type="text" :name="`{{ $name }}[${i}][alt]`" x-model="item.alt" placeholder="Alt text" class="a-input mt-2 py-1 text-xs">
                    <div class="mt-1.5 flex justify-between text-xs">
                        <button type="button" class="text-slate-500 hover:text-slate-800" @click="up(i)" x-show="i > 0">← Move</button>
                        <button type="button" class="ml-auto text-rose-600 hover:underline" @click="remove(i)">Remove</button>
                    </div>
                </div>
            </template>
        </div>
    @else
        <template x-if="selected.length">
            <div class="flex items-center gap-3">
                <img :src="selected[0].url" alt="" class="h-20 w-28 rounded-md border border-slate-200 object-cover">
                <button type="button" class="text-xs font-medium text-rose-600 hover:underline" @click="selected = []">Remove</button>
            </div>
        </template>
        <input type="hidden" name="{{ $name }}" :value="selected[0]?.id ?? ''">
    @endif

    <div class="mt-2 flex flex-wrap items-center gap-2">
        <button type="button" class="a-btn a-btn-secondary a-btn-sm" @click="show()">Choose from library</button>
        <label class="a-btn a-btn-secondary a-btn-sm cursor-pointer">
            <span x-text="uploading ? 'Uploading…' : 'Upload new image'"></span>
            <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="upload" {{ $multiple ? 'multiple' : '' }}>
        </label>
        <span class="text-xs text-rose-600" x-text="error" x-show="error"></span>
    </div>
    @if ($help)<p class="a-help">{{ $help }}</p>@endif
    @error($name)<p class="a-error">{{ $message }}</p>@enderror

    {{-- Rendered at the end of <body> so no parent layout can clip or offset the dialog --}}
    <template x-teleport="body">
    <div x-cloak x-show="open" x-transition.opacity.duration.200ms class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/50 p-4" @keydown.escape.window="open = false">
        <div x-show="open" x-transition:enter="transition duration-250 ease-out" x-transition:enter-start="opacity-0 scale-95 translate-y-2" x-transition:enter-end="opacity-100 scale-100 translate-y-0" class="flex h-[85vh] w-full max-w-5xl flex-col overflow-hidden rounded-xl bg-white shadow-2xl" @click.outside="open = false">
            <div class="flex items-center gap-3 border-b border-slate-200 p-4">
                <input type="search" x-model="q" @input.debounce.400ms="load()" placeholder="Search by name or alt text" class="a-input">
                <button type="button" class="a-btn a-btn-primary" @click="open = false">Done</button>
            </div>
            <div class="min-h-0 flex-1 overflow-y-auto p-4" @scroll.passive="if (next && !loading && $el.scrollTop + $el.clientHeight > $el.scrollHeight - 200) load(false)">
                <div class="grid auto-rows-max grid-cols-3 content-start gap-3 sm:grid-cols-4 lg:grid-cols-5">
                    <template x-for="item in items" :key="item.id">
                        <button type="button" class="group relative aspect-square overflow-hidden rounded-lg bg-slate-100 ring-2 ring-offset-2 transition duration-150" :class="isPicked(item) ? 'ring-lagoon-500' : 'ring-transparent hover:ring-slate-300'" @click="pick(item)" :title="item.name">
                            <img :src="item.url" :alt="item.alt || ''" loading="lazy" class="absolute inset-0 h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">
                            <span x-show="isPicked(item)" class="absolute right-1.5 top-1.5 inline-flex size-6 items-center justify-center rounded-full bg-lagoon-600 text-white shadow"><x-icon name="check" class="size-3.5" /></span>
                        </button>
                    </template>
                </div>
                <p x-show="!loading && items.length === 0" class="py-10 text-center text-sm text-slate-500">No images yet. Use "Upload new image".</p>
                <p x-show="loading" class="py-4 text-center text-sm text-slate-500">Loading…</p>
            </div>
            <div class="border-t border-slate-200 p-3 text-center" x-show="next">
                <button type="button" class="a-btn a-btn-secondary a-btn-sm" @click="load(false)" :disabled="loading">Load more</button>
            </div>
        </div>
    </div>
    </template>
</div>
