@extends('layouts.admin')
@section('title', 'Homepage')
@section('content')
<x-admin.page-header title="Homepage" subtitle="Homepage sections in the order they appear. The tours shown are those marked «Featured». Texts are shown on the website, so write them in Italian." />
<div class="a-card overflow-x-auto">
    <table class="a-table">
        <thead><tr><th>Order</th><th>Section</th><th>Title</th><th>Visible</th><th></th></tr></thead>
        <tbody class="divide-y divide-line/70">
        @foreach ($sections as $s)
            <tr>
                <td class="text-muted">{{ $s->sort_order }}</td>
                <td class="font-medium">{{ $s->label }}</td>
                <td class="text-slate-600">{{ \Illuminate\Support\Str::limit($s->title, 70) }}</td>
                <td><x-admin.badge :color="$s->is_visible ? 'emerald' : 'slate'">{{ $s->is_visible ? 'Yes' : 'No' }}</x-admin.badge></td>
                <td class="text-right"><a href="{{ route('admin.home.edit', $s) }}" class="a-btn a-btn-primary a-btn-sm"><x-icon name="pencil" class="size-3.5" /> Edit</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
