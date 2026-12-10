@extends('admin.auth.layout')
@section('title', 'Log in')
@section('content')
<h1 class="a-h1">Welcome back</h1>
<p class="mb-7 mt-1 text-sm text-muted">Log in to the Sullemani admin area.</p>
<form method="POST" action="{{ route('admin.login.attempt') }}" class="space-y-4">
    @csrf
    <x-admin.input name="email" type="email" label="Email" required autofocus autocomplete="username" />
    <x-admin.input name="password" type="password" label="Password" required autocomplete="current-password" />
    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" value="1" class="accent-lagoon-600"> Remember me on this device</label>
    <button class="a-btn a-btn-primary w-full py-2.5">Log in</button>
</form>
<p class="mt-4 text-center text-sm"><a href="{{ route('admin.password.request') }}" class="a-link">Forgot your password?</a></p>
@endsection
