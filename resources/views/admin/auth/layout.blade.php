<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title') – Admin · Sullemani Escursioni</title>
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="min-h-full bg-canvas">
<div class="grid min-h-screen lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">
    <aside class="a-side relative hidden overflow-hidden lg:flex lg:flex-col lg:justify-between lg:p-12">
        <div class="pointer-events-none absolute -right-32 -top-32 size-[28rem] rounded-full bg-lagoon-500/15 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-40 -left-24 size-[26rem] rounded-full bg-clay-500/10 blur-3xl" aria-hidden="true"></div>
        <div class="relative flex items-center gap-3">
            <span class="flex size-11 items-center justify-center rounded-xl bg-white"><img src="{{ asset('images/logo-mark.png') }}" alt="" class="h-8"></span>
            <div class="leading-tight"><p class="font-semibold text-white">Sullemani</p><p class="text-xs text-lagoon-200/70">Escursioni · Admin</p></div>
        </div>
        <div class="relative max-w-md">
            <p class="text-3xl font-semibold leading-tight tracking-tight text-white">Manage tours, bookings and guests in one place.</p>
            <ul class="mt-8 space-y-3 text-sm text-lagoon-100/80">
                <li class="flex items-center gap-3"><x-icon name="ticket" class="size-4 text-clay-400" /> Review and confirm booking requests</li>
                <li class="flex items-center gap-3"><x-icon name="boat" class="size-4 text-clay-400" /> Keep tours, prices and photos up to date</li>
                <li class="flex items-center gap-3"><x-icon name="inbox" class="size-4 text-clay-400" /> Answer guest messages quickly</li>
            </ul>
        </div>
        <p class="relative text-xs text-lagoon-200/50">Authorised staff only.</p>
    </aside>
    <main class="flex items-center justify-center p-6 sm:p-10">
        <div class="a-stagger w-full max-w-sm">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <span class="flex size-11 items-center justify-center rounded-xl bg-white shadow-sm ring-1 ring-line"><img src="{{ asset('images/logo-mark.png') }}" alt="" class="h-8"></span>
                <div class="leading-tight"><p class="font-semibold text-slate-900">Sullemani Escursioni</p><p class="text-xs text-muted">Admin area</p></div>
            </div>
            <div>
                @if (session('status'))<div class="mb-5 flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-sm text-emerald-800"><x-icon name="check-circle" class="size-4" /> {{ session('status') }}</div>@endif
                @yield('content')
            </div>
        </div>
    </main>
</div>
</body>
</html>
