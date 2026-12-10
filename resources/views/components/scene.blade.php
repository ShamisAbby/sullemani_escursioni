{{--
  Illustrated backgrounds in the brand style, used where no photo has been uploaded yet.
  name: beach (Zanzibar coast) | savanna (Tanzania safari)
--}}
@props(['name' => 'beach'])
@php $uid = 'sc'.substr(md5(uniqid('', true)), 0, 6); @endphp
<svg {{ $attributes->merge(['class' => 'block']) }} viewBox="0 0 400 520" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
@if ($name === 'savanna')
    <defs>
        <linearGradient id="{{ $uid }}-sky" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#5d8f95"/><stop offset=".45" stop-color="#e3a777"/><stop offset=".7" stop-color="#f3cf9c"/>
        </linearGradient>
        <linearGradient id="{{ $uid }}-land" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#c98b55"/><stop offset="1" stop-color="#8a5a33"/>
        </linearGradient>
    </defs>
    <rect width="400" height="520" fill="url(#{{ $uid }}-sky)"/>
    <circle cx="250" cy="300" r="62" fill="#fbe3b8" opacity=".9"/>
    <path d="M0 330 Q60 300 120 318 T250 312 T400 322 V520 H0Z" fill="#b97a4a" opacity=".55"/>
    <path d="M0 352 Q90 330 180 345 T400 340 V520 H0Z" fill="url(#{{ $uid }}-land)"/>
    {{-- acacia --}}
    <g fill="#3a2a1f">
        <path d="M92 352 C96 320 98 300 92 270 L98 270 C104 300 103 322 99 352Z"/>
        <path d="M95 280 C80 268 60 262 40 264 M97 276 C112 262 132 256 150 258" stroke="#3a2a1f" stroke-width="4" fill="none" stroke-linecap="round"/>
        <ellipse cx="96" cy="250" rx="78" ry="16"/>
        <ellipse cx="70" cy="258" rx="40" ry="9"/>
        <ellipse cx="128" cy="257" rx="36" ry="8"/>
    </g>
    {{-- giraffe (distant) --}}
    <g fill="#3a2a1f" transform="translate(300 300)">
        <path d="M0 52 L2 30 L-6 30 L-8 52 L-5 52 L-4 34 L0 34 L1 52Z"/>
        <path d="M-9 22 Q-6 16 6 18 L8 30 L-9 31Z"/>
        <path d="M4 20 L10 -6 L14 -5 L9 22Z"/>
        <path d="M9 -8 L18 -4 L17 -1 L10 -3Z"/>
        <path d="M6 30 L6 52 L9 52 L9 30Z"/>
    </g>
    <path d="M0 420 Q100 405 200 418 T400 410 V520 H0Z" fill="#6f4627" opacity=".7"/>
@else
    <defs>
        <linearGradient id="{{ $uid }}-sky" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#9fd6dc"/><stop offset="1" stop-color="#e9f7f4"/>
        </linearGradient>
        <linearGradient id="{{ $uid }}-sea" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#1d7f88"/><stop offset=".45" stop-color="#2fa9a8"/><stop offset="1" stop-color="#7fd9cf"/>
        </linearGradient>
        <linearGradient id="{{ $uid }}-sand" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#f6ead2"/><stop offset="1" stop-color="#e5cca0"/>
        </linearGradient>
    </defs>
    <rect width="400" height="520" fill="url(#{{ $uid }}-sky)"/>
    <circle cx="300" cy="150" r="30" fill="#fff8e6" opacity=".9"/>
    <g fill="#fff" opacity=".7"><ellipse cx="90" cy="165" rx="38" ry="8"/><ellipse cx="118" cy="158" rx="24" ry="7"/></g>
    <rect y="232" width="400" height="160" fill="url(#{{ $uid }}-sea)"/>
    {{-- dhow on the horizon --}}
    <g transform="translate(118 206)">
        <path d="M0 26 Q22 32 44 26 L40 32 Q22 36 4 32Z" fill="#3a2a1f"/>
        <path d="M20 26 L22 -4 L40 22Z" fill="#fffdf6"/>
        <path d="M22 -4 L23 27" stroke="#3a2a1f" stroke-width="1.4"/>
    </g>
    <path d="M0 262 Q50 258 100 262 T200 262 T300 262 T400 262" stroke="#fff" stroke-width="1.5" fill="none" opacity=".35"/>
    <path d="M0 300 Q50 295 100 300 T200 300 T300 300 T400 300" stroke="#fff" stroke-width="1.5" fill="none" opacity=".3"/>
    {{-- foam + sand --}}
    <path d="M0 372 Q40 360 80 370 T160 368 T240 372 T320 366 T400 370 V520 H0Z" fill="#fff" opacity=".85"/>
    <path d="M0 382 Q50 372 100 380 T200 378 T300 382 T400 376 V520 H0Z" fill="url(#{{ $uid }}-sand)"/>
    {{-- palm --}}
    <g transform="translate(372 520) scale(.82)">
        <path d="M0 0 C-6 -70 -22 -150 -58 -228 L-50 -230 C-12 -152 6 -72 10 0Z" fill="#7a5638"/>
        <g fill="#2f6b4f">
            <path d="M-54 -230 C-90 -250 -130 -246 -160 -220 C-122 -236 -88 -232 -56 -222Z"/>
            <path d="M-54 -230 C-70 -272 -104 -292 -140 -292 C-104 -280 -78 -260 -60 -226Z"/>
            <path d="M-54 -230 C-36 -270 -4 -286 30 -282 C-2 -272 -30 -254 -48 -226Z"/>
            <path d="M-54 -230 C-20 -236 16 -222 40 -196 C10 -214 -18 -222 -50 -222Z"/>
            <path d="M-54 -230 C-80 -214 -96 -184 -96 -150 C-86 -184 -70 -206 -50 -224Z" fill="#285c44"/>
        </g>
        <g fill="#6b4a2f"><circle cx="-56" cy="-224" r="5"/><circle cx="-48" cy="-222" r="4.5"/></g>
    </g>
@endif
</svg>
