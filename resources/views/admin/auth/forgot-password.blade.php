@extends('admin.auth.layout')
@section('title', 'Forgot password')
@section('content')
<h1 class="a-h1 mb-1">Forgot password</h1>
<p class="mb-7 text-sm text-muted">Enter your account email and we'll send you a link to set a new password.</p>
<form method="POST" action="{{ route('admin.password.email') }}" class="space-y-4">
    @csrf
    <x-admin.input name="email" type="email" label="Email" required autofocus />
    <button class="a-btn a-btn-primary w-full">Send link</button>
</form>
<p class="mt-4 text-center text-sm"><a href="{{ route('admin.login') }}" class="a-link">Back to login</a></p>
@endsection
