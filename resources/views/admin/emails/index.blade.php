@extends('layouts.admin')
@section('title', 'Email log')
@section('content')
<x-admin.page-header title="Email log" subtitle="All emails sent by the website. Failed ones can be retried." />
<div class="a-pills mb-4 flex gap-2 text-sm">
    @foreach (['' => 'All', 'failed' => 'Failed', 'queued' => 'Queued', 'sent' => 'Sent'] as $v => $l)
        <a href="{{ route('admin.emails.index', array_filter(['stato' => $v])) }}" class="a-pill {{ request('stato', '') === $v ? 'a-pill-active' : '' }}">{{ $l }}</a>
    @endforeach
</div>
<div class="a-card overflow-x-auto">
    <table class="a-table">
        <thead><tr><th>Type</th><th>Recipient</th><th>Reference</th><th>Date</th><th>Status</th><th></th></tr></thead>
        <tbody class="divide-y divide-line/70">
        @forelse ($logs as $log)
            <tr>
                <td>{{ $log->typeLabel() }}<div class="text-xs text-muted">{{ \Illuminate\Support\Str::limit($log->subject, 60) }}</div></td>
                <td class="text-slate-600">{{ $log->recipient }}</td>
                <td>
                    @if ($log->booking)<a href="{{ route('admin.bookings.show', $log->booking) }}" class="a-link">{{ $log->booking->reference }}</a>
                    @elseif ($log->inquiry && auth()->user()->hasPermission('inquiries'))<a href="{{ route('admin.inquiries.show', $log->inquiry) }}" class="a-link">Inquiry #{{ $log->inquiry_id }}</a>@endif
                </td>
                <td class="whitespace-nowrap text-xs text-muted">{{ $log->created_at->format('d/m/Y H:i') }}<div>{{ $log->attempts }} attempts</div></td>
                <td>
                    <x-admin.badge :color="['sent' => 'emerald', 'failed' => 'rose', 'queued' => 'amber'][$log->status] ?? 'slate'">{{ ['sent' => 'Sent', 'failed' => 'Failed', 'queued' => 'Queued'][$log->status] ?? $log->status }}</x-admin.badge>
                    @if ($log->error)<div class="mt-1 max-w-sm text-xs text-rose-600">{{ \Illuminate\Support\Str::limit($log->error, 200) }}</div>@endif
                </td>
                <td class="text-right">@if ($log->status !== 'sent')<form method="POST" action="{{ route('admin.emails.retry', $log) }}">@csrf<button class="a-btn a-btn-secondary a-btn-sm">Retry</button></form>@endif</td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-12 text-center text-muted">No emails logged yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
