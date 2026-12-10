@extends('layouts.admin')
@section('title', 'Pages')
@section('content')
<x-admin.page-header title="Pages" subtitle="Website pages (About, legal pages) and the intro texts of system pages. Content is shown on the website, so write it in Italian.">
    <x-slot:actions><a href="{{ route('admin.pages.create') }}" class="a-btn a-btn-primary">New page</a></x-slot:actions>
</x-admin.page-header>
<div class="a-card overflow-x-auto">
    <table class="a-table">
        <thead><tr><th>Title</th><th>Type</th><th>Status</th><th>Footer</th><th></th></tr></thead>
        <tbody class="divide-y divide-line/70">
        @foreach ($pages as $p)
            <tr>
                <td><a href="{{ route('admin.pages.edit', $p) }}" class="font-medium text-slate-900 hover:text-lagoon-700 hover:underline">{{ $p->title }}</a><div class="text-xs text-muted">/{{ $p->slug }}</div>
                    @if ($p->review_notes)<x-admin.badge color="amber" class="mt-1">To complete</x-admin.badge>@endif</td>
                <td class="text-slate-600">{{ \App\Models\Page::TEMPLATES[$p->template] ?? $p->template }}</td>
                <td><x-admin.badge :color="$p->status->badge()">{{ $p->status->label() }}</x-admin.badge></td>
                <td class="text-slate-600">{{ $p->show_in_footer ? 'Yes' : '—' }}</td>
                <td class="whitespace-nowrap text-right">
                    <a href="{{ route('admin.pages.edit', $p) }}" class="a-btn a-btn-primary a-btn-sm"><x-icon name="pencil" class="size-3.5" /> Edit</a>
                    @if ($p->template !== 'system' && $p->isPublished())<a href="{{ route('pages.show', $p->slug) }}" target="_blank" class="a-btn a-btn-secondary a-btn-sm">View</a>@endif
                    @if ($p->template !== 'system')
                        <form method="POST" action="{{ route('admin.pages.destroy', $p) }}" class="inline" data-confirm="Delete this page?">@csrf @method('DELETE')<button class="a-btn a-btn-sm text-rose-600 hover:bg-rose-50">Delete</button></form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
