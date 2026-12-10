@extends('layouts.admin')
@section('title', 'Destinations')
@section('content')
<x-admin.page-header title="Destinations">
    <x-slot:actions><a href="{{ route('admin.destinations.create') }}" class="a-btn a-btn-primary">New destination</a></x-slot:actions>
</x-admin.page-header>
<div class="a-card overflow-x-auto">
    <table class="a-table">
        <thead><tr><th>Name</th>@if ('destinations' === 'destinations')<th>Area</th>@endif<th>Tours</th><th>Status</th><th>Order</th><th class="text-right"></th></tr></thead>
        <tbody class="divide-y divide-line/70">
        @forelse ($items as $item)
            <tr>
                <td><a href="{{ route('admin.destinations.edit', $item) }}" class="font-medium text-slate-900 hover:text-lagoon-700 hover:underline">{{ $item->name }}</a><div class="text-xs text-muted">/{{ $item->slug }}</div></td>
                @if ('destinations' === 'destinations')<td class="text-slate-600">{{ \App\Models\Destination::REGIONS_EN[$item->region] ?? $item->region }}</td>@endif
                <td class="text-slate-600">{{ $item->tours_count }}</td>
                <td><x-admin.badge :color="$item->is_published ? 'emerald' : 'slate'">{{ $item->is_published ? 'Published' : 'Hidden' }}</x-admin.badge></td>
                <td class="text-slate-600">{{ $item->sort_order }}</td>
                <td class="whitespace-nowrap text-right">
                    <a href="{{ route('admin.destinations.edit', $item) }}" class="a-btn a-btn-primary a-btn-sm"><x-icon name="pencil" class="size-3.5" /> Edit</a>
                    <a href="{{ route('destinations.show', $item) }}" target="_blank" class="a-btn a-btn-secondary a-btn-sm">View</a>
                    <form method="POST" action="{{ route('admin.destinations.destroy', $item) }}" class="inline" data-confirm="Delete this destination? Linked tours will not be deleted.">@csrf @method('DELETE')<button class="a-btn a-btn-sm text-rose-600 hover:bg-rose-50">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-10 text-center text-muted">No destinations.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
