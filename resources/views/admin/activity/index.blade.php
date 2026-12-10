@extends('layouts.admin')
@section('title', 'Activity log')
@section('content')
<x-admin.page-header title="Activity log" subtitle="Important actions performed in the admin panel." />
<form method="GET" class="a-filters mb-4 flex flex-wrap gap-2">
    <select name="utente" class="a-input max-w-xs"><option value="">All users</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('utente') == $u->id)>{{ $u->name }}</option>@endforeach</select>
    <select name="azione" class="a-input max-w-xs">
        <option value="">All actions</option>
        @foreach (['booking' => 'Bookings', 'tour' => 'Tours', 'user' => 'Users', 'auth' => 'Logins', 'settings' => 'Settings', 'page' => 'Pages', 'review' => 'Reviews', 'media' => 'Media'] as $v => $l)<option value="{{ $v }}" @selected(request('azione') === $v)>{{ $l }}</option>@endforeach
    </select>
    <button class="a-btn a-btn-secondary">Filter</button>
</form>
<div class="a-card overflow-x-auto">
    <table class="a-table">
        <thead><tr><th>Date</th><th>User</th><th>Action</th><th>IP</th></tr></thead>
        <tbody class="divide-y divide-line/70">
        @forelse ($logs as $log)
            <tr>
                <td class="whitespace-nowrap text-xs text-muted">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                <td>@if ($log->user)<span class="inline-flex items-center gap-2"><x-admin.avatar :user="$log->user" size="size-6 text-[0.6rem]" />{{ $log->user->name }}</span>@else — @endif</td>
                <td>{{ $log->description }} <span class="text-xs text-slate-400">{{ $log->action }}</span></td>
                <td class="text-xs text-muted">{{ $log->ip_address }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="py-10 text-center text-muted">No activity.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
