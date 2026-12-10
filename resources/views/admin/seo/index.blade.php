@extends('layouts.admin')
@php
    $check = function ($title, $desc) {
        $issues = [];
        $tl = mb_strlen((string) $title); $dl = mb_strlen((string) $desc);
        if (! $desc) $issues[] = 'missing meta description';
        elseif ($dl < 70) $issues[] = 'description too short';
        elseif ($dl > 165) $issues[] = 'description too long';
        if ($tl > 65) $issues[] = 'title too long';
        return $issues;
    };
@endphp
@section('title', 'SEO')
@section('content')
<x-admin.page-header title="SEO & redirects" subtitle="Quick metadata check and management of moved links." />

<div class="mb-6 grid gap-4 md:grid-cols-3">
    <div class="a-card a-card-pad text-sm"><p class="font-semibold">Sitemap</p><a href="{{ route('sitemap') }}" target="_blank" class="a-link">{{ route('sitemap') }}</a><p class="a-help">Submit it to Google Search Console.</p></div>
    <div class="a-card a-card-pad text-sm"><p class="font-semibold">Robots.txt</p><a href="{{ route('robots') }}" target="_blank" class="a-link">{{ route('robots') }}</a><p class="a-help">Blocks everything until APP_ENV is «production».</p></div>
    <div class="a-card a-card-pad text-sm"><p class="font-semibold">Duplicate titles</p><p class="{{ $titles ? 'text-rose-600' : 'text-emerald-700' }}">{{ $titles ? implode(', ', $titles) : 'None' }}</p></div>
</div>

<div class="a-card mb-6 overflow-x-auto">
    <h2 class="a-h2 px-5 pt-5">Published tours</h2>
    <table class="a-table mt-3">
        <thead><tr><th>Tours</th><th>SEO title</th><th>Notes</th></tr></thead>
        <tbody class="divide-y divide-line/70">
        @foreach ($tours as $t)
            @php $issues = $check($t->seo_title ?: $t->title, $t->seo_description ?: $t->summary); if (! $t->featured_image_id) $issues[] = 'no photo'; @endphp
            <tr>
                <td>@if (auth()->user()->hasPermission('tours'))<a href="{{ route('admin.tours.edit', $t) }}" class="a-link">{{ $t->title }}</a>@else{{ $t->title }}@endif</td>
                <td class="text-slate-600">{{ $t->seo_title ?: '— (uses the title)' }} <span class="text-xs text-slate-400">{{ mb_strlen($t->seo_title ?: $t->title) }} chars</span></td>
                <td>@forelse ($issues as $i)<x-admin.badge color="amber" class="mr-1">{{ $i }}</x-admin.badge>@empty<x-admin.badge color="emerald">OK</x-admin.badge>@endforelse</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="a-card mb-6 overflow-x-auto">
    <h2 class="a-h2 px-5 pt-5">Pages, categories and destinations</h2>
    <table class="a-table mt-3">
        <tbody class="divide-y divide-line/70">
        @foreach ([[$pages, 'title', 'pages'], [$categories, 'name', 'categories'], [$destinations, 'name', 'destinations']] as [$list, $field, $route])
            @foreach ($list as $item)
                @php $issues = $check($item->seo_title ?: $item->{$field}, $item->seo_description); @endphp
                <tr>
                    <td>{{ $item->{$field} }} <span class="text-xs text-slate-400">/{{ $item->slug }}</span></td>
                    <td>@forelse ($issues as $i)<x-admin.badge color="amber" class="mr-1">{{ $i }}</x-admin.badge>@empty<x-admin.badge color="emerald">OK</x-admin.badge>@endforelse</td>
                </tr>
            @endforeach
        @endforeach
        </tbody>
    </table>
</div>

<div class="a-card overflow-x-auto">
    <h2 class="a-h2 px-5 pt-5">Redirects</h2>
    <p class="a-help px-5">When you change the slug of a tour, category, destination or page, the redirect is created automatically.</p>
    <table class="a-table mt-3">
        <thead><tr><th>From</th><th>To</th><th>Type</th><th>Hits</th><th></th></tr></thead>
        <tbody class="divide-y divide-line/70">
        @forelse ($redirects as $r)
            <tr><td>{{ $r->from_path }}</td><td class="text-slate-600">{{ $r->to_url }}</td><td>{{ $r->status_code }}</td><td>{{ $r->hits }}</td>
                <td class="text-right"><form method="POST" action="{{ route('admin.seo.redirects.destroy', $r) }}" data-confirm="Delete this redirect?">@csrf @method('DELETE')<button class="a-btn a-btn-sm text-rose-600 hover:bg-rose-50">Delete</button></form></td></tr>
        @empty
            <tr><td colspan="5" class="py-6 text-center text-muted">No redirects.</td></tr>
        @endforelse
        </tbody>
    </table>
    <form method="POST" action="{{ route('admin.seo.redirects.store') }}" class="grid gap-2 border-t border-line p-4 sm:grid-cols-[1fr_1fr_8rem_auto]">
        @csrf
        <input name="from_path" placeholder="/old-address" class="a-input" required>
        <input name="to_url" placeholder="/new-address" class="a-input" required>
        <select name="status_code" class="a-input"><option value="301">301 permanent</option><option value="302">302 temporary</option></select>
        <button class="a-btn a-btn-secondary">Add</button>
    </form>
</div>
@endsection
