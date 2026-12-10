@extends('layouts.admin')
@section('title', 'Administrators')
@section('content')
<x-admin.page-header title="Administrators" subtitle="There is only one Super Admin. Administrators only see the modules they are allowed to use.">
    <x-slot:actions><a href="{{ route('admin.users.create') }}" class="a-btn a-btn-primary">New administrator</a></x-slot:actions>
</x-admin.page-header>
<div class="a-card overflow-x-auto">
    <table class="a-table">
        <thead><tr><th>Name</th><th>Role</th><th>Permissions</th><th>Status</th><th>Last login</th><th></th></tr></thead>
        <tbody class="divide-y divide-line/70">
        @foreach ($users as $u)
            <tr>
                <td><div class="flex items-center gap-3"><x-admin.avatar :user="$u" size="size-9" /><div><div class="font-medium">{{ $u->name }}</div><div class="text-xs font-normal text-muted">{{ $u->email }}</div></div></div></td>
                <td><x-admin.badge :color="$u->isSuperAdmin() ? 'lagoon' : 'slate'">{{ $u->roleLabel() }}</x-admin.badge></td>
                <td class="max-w-md text-xs text-slate-600">{{ $u->isSuperAdmin() ? 'All' : (collect($u->permissions ?? [])->map(fn ($p) => \App\Enums\Permission::tryFrom($p)?->label())->filter()->implode(', ') ?: 'None') }}</td>
                <td><x-admin.badge :color="$u->is_active ? 'emerald' : 'rose'">{{ $u->is_active ? 'Active' : 'Deactivated' }}</x-admin.badge></td>
                <td class="whitespace-nowrap text-xs text-muted">{{ $u->last_login_at?->format('d/m/Y H:i') ?? 'Never' }}</td>
                <td class="whitespace-nowrap text-right">
                    @unless ($u->isSuperAdmin())
                        <a href="{{ route('admin.users.edit', $u) }}" class="a-btn a-btn-primary a-btn-sm"><x-icon name="pencil" class="size-3.5" /> Edit</a>
                        @if ($u->is_active && ! $u->is(auth()->user()))
                            <form method="POST" action="{{ route('admin.users.password-reset', $u) }}" class="inline" data-confirm="Send a password reset email to {{ $u->name }}?" data-confirm-text="They receive a link at {{ $u->email }} to choose a new password. Their current password keeps working until they change it." data-confirm-ok="Send email">@csrf<button class="a-btn a-btn-secondary a-btn-sm" title="Send password reset email"><x-icon name="mail" class="size-3.5" /> Reset password</button></form>
                        @endif
                        <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline" data-confirm="Delete {{ $u->name }}'s account?" data-confirm-text="They will no longer be able to log in to the admin panel." data-confirm-ok="Delete account">@csrf @method('DELETE')<button class="a-btn a-btn-sm text-rose-600 hover:bg-rose-50">Delete</button></form>
                    @endunless
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
