@extends('admin.auth.layout')
@section('title', 'New password')
@section('content')
<h1 class="a-h1 mb-6">Set a new password</h1>
<form method="POST" action="{{ route('admin.password.update') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <x-admin.input name="email" type="email" label="Email" :value="$email" required />
    <x-admin.input name="password" type="password" label="New password" required help="At least 10 characters, with upper and lower case letters and numbers." autocomplete="new-password" />
    <x-admin.input name="password_confirmation" type="password" label="Repeat password" required autocomplete="new-password" />
    <button class="a-btn a-btn-primary w-full">Save password</button>
</form>
@endsection
