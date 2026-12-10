@extends('layouts.admin')
@section('title', 'Tours & excursions')
@section('content')
<x-admin.page-header title="Tours & excursions" subtitle="All packages shown on the website. Tour content is public, so write it in Italian.">
    <x-slot:actions><a href="{{ route('admin.tours.create') }}" class="a-btn a-btn-primary">New tour</a></x-slot:actions>
</x-admin.page-header>

<form method="GET" class="a-filters mb-4 flex flex-wrap gap-2">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search by title" class="a-input max-w-xs">
    <select name="stato" class="a-input max-w-[12rem]">
        <option value="">All statuses</option>
        @foreach (\App\Enums\ContentStatus::options() as $v => $l)<option value="{{ $v }}" @selected(request('stato') === $v)>{{ $l }}</option>@endforeach
    </select>
    <select name="categoria" class="a-input max-w-[14rem]">
        <option value="">All categories</option>
        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('categoria') == $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="da_verificare" value="1" @checked(request('da_verificare')) class="accent-lagoon-600"> Only to verify</label>
    <button class="a-btn a-btn-secondary">Filter</button>
</form>

<div class="a-card overflow-x-auto lg:overflow-visible">
    <table class="a-table">
        <thead><tr><th>Tours</th><th>Category / destination</th><th>Price</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
        <tbody class="divide-y divide-line/70">
        @forelse ($tours as $tour)
            <tr>
                <td class="min-w-[16rem]">
                    <div class="flex gap-3">
                        <a href="{{ route('admin.tours.edit', $tour) }}" class="shrink-0" tabindex="-1" aria-hidden="true">
                        @if ($tour->featuredImage)
                            <img src="{{ $tour->featuredImage->variantUrl('sm') }}" alt="" class="h-12 w-16 rounded object-cover">
                        @else
                            <span class="flex h-12 w-16 items-center justify-center rounded bg-slate-100 text-[10px] text-slate-400">no photo</span>
                        @endif
                        </a>
                        <div>
                            <a href="{{ route('admin.tours.edit', $tour) }}" class="font-medium text-slate-900 hover:text-lagoon-700 hover:underline">{{ $tour->title }}</a>
                            <div class="mt-0.5 flex flex-wrap gap-1.5 text-xs text-muted">
                                @if ($tour->source_ref)<span>{{ $tour->source_ref }}</span>@endif
                                @if ($tour->is_featured)<x-admin.badge color="lagoon">Featured</x-admin.badge>@endif
                                @if ($tour->review_notes)<x-admin.badge color="amber">To verify</x-admin.badge>@endif
                                @if ($tour->review_items_count)<x-admin.badge color="amber">{{ $tour->review_items_count }} unconfirmed services</x-admin.badge>@endif
                            </div>
                        </div>
                    </div>
                </td>
                <td class="text-slate-600">{{ $tour->category?->name ?? '—' }}<div class="text-xs text-muted">{{ $tour->destination?->name }}</div></td>
                <td class="whitespace-nowrap text-slate-600">{{ $tour->price ? \App\Support\Money::format($tour->price, $tour->currency) : 'On request' }}</td>
                <td><x-admin.badge :color="$tour->status->badge()">{{ $tour->status->label() }}</x-admin.badge></td>
                <td class="whitespace-nowrap text-right">
                    <div class="inline-flex items-center justify-end gap-1.5">
                        <a href="{{ route('admin.tours.edit', $tour) }}" class="a-btn a-btn-primary a-btn-sm"><x-icon name="pencil" class="size-3.5" /> Edit</a>
                        <a href="{{ $tour->isPublished() ? route('tours.show', $tour) : route('admin.tours.preview', $tour) }}" target="_blank" class="a-btn a-btn-secondary a-btn-sm">{{ $tour->isPublished() ? 'View' : 'Preview' }}</a>
                        <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                            <button type="button" class="a-btn a-btn-secondary a-btn-sm px-2" @click="open = !open" :aria-expanded="open" aria-label="More actions for {{ $tour->title }}">
                                <svg viewBox="0 0 24 24" class="size-4" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/></svg>
                            </button>
                            <div x-show="open" x-cloak x-transition.origin.top.right
                                 class="absolute right-0 z-20 mt-1.5 w-44 rounded-lg border border-line bg-white p-1 text-left shadow-[var(--shadow-pop)]">
                                <form method="POST" action="{{ route('admin.tours.status', $tour) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $tour->isPublished() ? 'unpublished' : 'published' }}">
                                    <button data-no-spinner class="flex w-full items-center gap-2 rounded-md px-2.5 py-1.5 text-sm text-slate-700 hover:bg-canvas"><x-icon :name="$tour->isPublished() ? 'x' : 'check'" class="size-4 text-slate-400" /> {{ $tour->isPublished() ? 'Unpublish' : 'Publish' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.tours.duplicate', $tour) }}">@csrf
                                    <button data-no-spinner class="flex w-full items-center gap-2 rounded-md px-2.5 py-1.5 text-sm text-slate-700 hover:bg-canvas"><x-icon name="file" class="size-4 text-slate-400" /> Duplicate</button>
                                </form>
                                <form method="POST" action="{{ route('admin.tours.destroy', $tour) }}" data-confirm="Delete the tour &quot;{{ $tour->title }}&quot;? Existing bookings will be kept.">
                                    @csrf @method('DELETE')
                                    <button data-no-spinner class="flex w-full items-center gap-2 rounded-md px-2.5 py-1.5 text-sm text-rose-600 hover:bg-rose-50"><x-icon name="alert" class="size-4" /> Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="py-12 text-center text-muted">No tours found. <a href="{{ route('admin.tours.create') }}" class="a-link">Create the first tour</a>.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $tours->links() }}</div>
@endsection
