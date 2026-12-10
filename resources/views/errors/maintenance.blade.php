@php
    $siteName = \App\Support\Settings::get('company_name', 'Sullemani Escursioni Zanzibar');
    $whatsapp = \App\Support\Settings::whatsappUrl('Ciao! Ho visto che il sito è in manutenzione, vorrei informazioni sulle escursioni.');
    $email = \App\Support\Settings::get('company_email');
    $preview = $preview ?? false;
@endphp
<!DOCTYPE html>
<html lang="it" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Sito in manutenzione – {{ $siteName }}</title>
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    @vite(['resources/css/app.css'])
    <style>
        @keyframes m-rise { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
        @keyframes m-wave { from { transform: translateX(0); } to { transform: translateX(-50%); } }
        @keyframes m-bob { 0%, 100% { transform: translateY(0) rotate(-2deg); } 50% { transform: translateY(-6px) rotate(2deg); } }
        .m-step { animation: m-rise .7s cubic-bezier(.22,1,.36,1) both; animation-delay: calc(var(--d, 0) * 110ms); }
        .m-wave { animation: m-wave 14s linear infinite; }
        .m-wave-slow { animation: m-wave 22s linear infinite reverse; }
        .m-bob { animation: m-bob 4s ease-in-out infinite; transform-origin: 50% 80%; }
        @media (prefers-reduced-motion: reduce) { .m-step, .m-wave, .m-wave-slow, .m-bob { animation: none !important; } }
    </style>
</head>
<body class="relative flex min-h-full flex-col overflow-x-hidden bg-foam text-ink">
    @if ($preview)
        <div class="relative z-20 bg-slate-900 px-4 py-2 text-center text-sm text-white">Preview — this is what visitors see while maintenance mode is on. <a href="{{ route('admin.maintenance.index') }}" class="font-semibold underline">Back to admin</a></div>
    @endif

    <main class="relative z-10 mx-auto flex w-full max-w-xl flex-1 flex-col items-center justify-center px-6 py-16 text-center">
        <span class="m-step m-bob flex size-20 items-center justify-center rounded-2xl bg-white shadow-sm ring-1 ring-black/5" style="--d:0">
            <img src="{{ asset('images/logo-mark.png') }}" alt="{{ $siteName }}" class="h-14">
        </span>
        <p class="m-step mt-8 text-xs font-semibold uppercase tracking-[0.2em] text-clay-600" style="--d:1">Manutenzione in corso</p>
        <h1 class="m-step mt-3 font-display text-4xl leading-tight text-lagoon-800 sm:text-5xl" style="--d:2">Torniamo subito</h1>
        <p class="m-step mt-5 text-lg leading-relaxed text-stone" style="--d:3">
            {{ $message ?: 'Stiamo aggiornando il sito per offrirti un’esperienza migliore. Torna a trovarci tra poco!' }}
        </p>

        @if ($whatsapp || $email)
            <div class="m-step mt-9 flex flex-col items-center gap-3 sm:flex-row" style="--d:4">
                @if ($whatsapp)
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-whatsapp"><x-icon name="whatsapp" /> Scrivici su WhatsApp</a>
                @endif
                @if ($email)
                    <a href="mailto:{{ $email }}" class="btn btn-outline"><x-icon name="mail" class="size-4" /> {{ $email }}</a>
                @endif
            </div>
            <p class="m-step mt-4 text-sm text-stone" style="--d:5">Nel frattempo puoi contattarci per informazioni e prenotazioni.</p>
        @endif
    </main>

    {{-- Gentle animated waves --}}
    <div class="pointer-events-none relative h-28 w-full overflow-hidden" aria-hidden="true">
        <svg class="m-wave-slow absolute bottom-3 left-0 h-20 w-[200%] text-lagoon-200/60" viewBox="0 0 1440 80" preserveAspectRatio="none"><path fill="currentColor" d="M0 40c120 0 240-28 360-28s240 28 360 28 240-28 360-28 240 28 360 28v40H0z"/></svg>
        <svg class="m-wave absolute bottom-0 left-0 h-16 w-[200%] text-lagoon-500/70" viewBox="0 0 1440 80" preserveAspectRatio="none"><path fill="currentColor" d="M0 40c120 0 240-28 360-28s240 28 360 28 240-28 360-28 240 28 360 28v40H0z"/></svg>
    </div>
</body>
</html>
