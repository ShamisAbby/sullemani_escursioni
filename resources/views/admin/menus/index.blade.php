@extends('layouts.admin')
@section('title', 'Menus')
@section('content')
<x-admin.page-header title="Navigation menus" subtitle="Main menu and footer links. Internal links start with «/», e.g. /escursioni. Labels appear on the website, so write them in Italian." />

@foreach (\App\Models\MenuItem::LOCATIONS as $loc => $locLabel)
    <div class="a-card mb-6 overflow-x-auto">
        <h2 class="a-h2 px-5 pt-5">{{ $locLabel }}</h2>
        <table class="a-table mt-3">
            <thead><tr><th>Label</th><th>Link</th><th>Parent</th><th>Order</th><th>Active</th><th></th></tr></thead>
            <tbody class="divide-y divide-line/70">
            @foreach ($items[$loc] ?? [] as $item)
                <tr x-data="{ edit: false }">
                    <td colspan="6" class="p-0">
                        <div class="flex flex-wrap items-center gap-4 px-4 py-3" x-show="!edit">
                            <span class="min-w-[10rem] font-medium">@if ($item->parent_id)<span class="text-slate-400">↳ </span>@endif{{ $item->label }}</span>
                            <span class="min-w-[12rem] flex-1 text-slate-600">{{ $item->url }}</span>
                            <span class="w-28 text-muted">{{ $item->parent?->label ?? '—' }}</span>
                            <span class="w-12 text-muted">{{ $item->sort_order }}</span>
                            <span class="w-14">{{ $item->is_active ? 'Yes' : 'No' }}</span>
                            <span class="ml-auto flex gap-2">
                                <button type="button" class="a-btn a-btn-secondary a-btn-sm" @click="edit = true">Edit</button>
                                <form method="POST" action="{{ route('admin.menus.destroy', $item) }}" data-confirm="Delete this item?">@csrf @method('DELETE')<button class="a-btn a-btn-sm text-rose-600 hover:bg-rose-50">Delete</button></form>
                            </span>
                        </div>
                        <form x-show="edit" x-cloak method="POST" action="{{ route('admin.menus.update', $item) }}" class="grid gap-2 bg-canvas px-4 py-3 sm:grid-cols-6">
                            @csrf @method('PUT')
                            <input type="hidden" name="location" value="{{ $loc }}">
                            <input name="label" value="{{ $item->label }}" class="a-input" required>
                            <input name="url" value="{{ $item->url }}" class="a-input sm:col-span-2" required>
                            <select name="parent_id" class="a-input" @disabled($loc !== 'header')><option value="">No parent</option>@foreach ($parents as $p)@if ($p->id !== $item->id)<option value="{{ $p->id }}" @selected($item->parent_id === $p->id)>{{ $p->label }}</option>@endif @endforeach</select>
                            <input type="number" name="sort_order" value="{{ $item->sort_order }}" class="a-input">
                            <div class="flex items-center gap-3 text-xs">
                                <input type="hidden" name="is_active" value="0"><label class="flex items-center gap-1"><input type="checkbox" name="is_active" value="1" @checked($item->is_active)> Active</label>
                                <input type="hidden" name="new_tab" value="0"><label class="flex items-center gap-1"><input type="checkbox" name="new_tab" value="1" @checked($item->new_tab)> New tab</label>
                            </div>
                            <div class="flex gap-2 sm:col-span-6"><button class="a-btn a-btn-primary a-btn-sm">Save</button><button type="button" class="a-btn a-btn-secondary a-btn-sm" @click="edit = false">Cancel</button></div>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <form method="POST" action="{{ route('admin.menus.store') }}" class="grid gap-2 border-t border-line p-4 sm:grid-cols-6">
            @csrf
            <input type="hidden" name="location" value="{{ $loc }}">
            <input type="hidden" name="is_active" value="1">
            <input name="label" placeholder="Label" class="a-input" required>
            <input name="url" placeholder="/page or https://…" class="a-input sm:col-span-2" required>
            @if ($loc === 'header')
                <select name="parent_id" class="a-input"><option value="">Top-level item</option>@foreach ($parents as $p)<option value="{{ $p->id }}">Under «{{ $p->label }}»</option>@endforeach</select>
            @else <span></span> @endif
            <input type="number" name="sort_order" placeholder="Order" class="a-input">
            <button class="a-btn a-btn-secondary">Add item</button>
        </form>
    </div>
@endforeach
@endsection
