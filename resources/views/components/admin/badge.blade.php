@props(['color' => 'slate', 'dot' => true])
@php
$map = [
    'slate' => ['bg-slate-100 text-slate-700', 'bg-slate-400'],
    'amber' => ['bg-amber-50 text-amber-800', 'bg-amber-500'],
    'sky' => ['bg-sky-50 text-sky-800', 'bg-sky-500'],
    'violet' => ['bg-violet-50 text-violet-800', 'bg-violet-500'],
    'emerald' => ['bg-emerald-50 text-emerald-800', 'bg-emerald-500'],
    'rose' => ['bg-rose-50 text-rose-700', 'bg-rose-500'],
    'lagoon' => ['bg-lagoon-50 text-lagoon-800', 'bg-lagoon-500'],
];
[$tone, $dotTone] = $map[$color] ?? $map['slate'];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium '.$tone]) }}>
    @if ($dot)<span class="size-1.5 rounded-full {{ $dotTone }}" aria-hidden="true"></span>@endif{{ $slot }}
</span>
