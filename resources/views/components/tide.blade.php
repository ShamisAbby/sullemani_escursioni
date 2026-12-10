{{-- Single-stroke wave, drawn with the same line weight feel as the logo --}}
@props(['class' => 'text-lagoon-300'])
<svg {{ $attributes->merge(['class' => 'block h-5 w-full '.$class]) }} viewBox="0 0 1200 20" preserveAspectRatio="none" fill="none" aria-hidden="true">
    <path d="M0 12 C 50 4, 100 4, 150 12 S 250 20, 300 12 S 400 4, 450 12 S 550 20, 600 12 S 700 4, 750 12 S 850 20, 900 12 S 1000 4, 1050 12 S 1150 20, 1200 12" stroke="currentColor" stroke-width="1.5" vector-effect="non-scaling-stroke"/>
</svg>
