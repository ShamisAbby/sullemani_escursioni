@extends('layouts.admin')
@php $granted = old('permissions', $user->permissions ?? []); @endphp
@section('title', $user->exists ? $user->name : 'New administrator')
@section('content')
<x-admin.page-header :title="$user->exists ? $user->name : 'New administrator'" :back="route('admin.users.index')" />
<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="grid max-w-4xl gap-6 lg:grid-cols-2">
    @csrf @if ($user->exists) @method('PUT') @endif
    <div class="a-card a-card-pad space-y-4">
        <x-admin.input name="name" label="Name" :value="$user->name" required />
        <x-admin.input name="email" type="email" label="Email" :value="$user->email" required />
        <x-admin.input name="password" type="password" :label="$user->exists ? 'New password (leave empty to keep the current one)' : 'Password'" :required="! $user->exists" help="At least 10 characters, with upper and lower case letters and numbers." autocomplete="new-password" />
        <x-admin.input name="password_confirmation" type="password" label="Repeat password" autocomplete="new-password" />
        <x-admin.checkbox name="is_active" label="Active account" :checked="$user->exists ? $user->is_active : true" help="A deactivated account cannot log in." />
        <p class="text-xs text-muted">Role: Administrator. The Super Admin role cannot be assigned here.</p>
    </div>
    <div class="a-card a-card-pad">
        <h2 class="a-h2 mb-3">Allowed modules</h2>
        <div class="space-y-2.5">
            @foreach ($permissions as $p)
                <label class="flex items-start gap-2.5 text-sm"><input type="checkbox" name="permissions[]" value="{{ $p->value }}" @checked(in_array($p->value, $granted)) class="mt-0.5 accent-lagoon-600"> {{ $p->label() }}</label>
            @endforeach
        </div>
        <p class="mt-4 text-xs text-muted">Global settings, administrator accounts and the activity log are reserved for the Super Admin.</p>
    </div>
    <div class="lg:col-span-2"><button class="a-btn a-btn-primary">Save</button></div>
</form>
@endsection
