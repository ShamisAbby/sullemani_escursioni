{{--
  Responsive image from the media library.
  When no image exists yet, a branded tile (gradient in the logo colours + line drawing) is shown.
--}}
@props(['media' => null, 'alt' => '', 'sizes' => '100vw', 'eager' => false, 'class' => '', 'placeholderLabel' => 'Foto in arrivo'])
@if ($media)
    <img src="{{ $media->variantUrl('md') }}"
         @if ($media->srcset()) srcset="{{ $media->srcset() }}" sizes="{{ $sizes }}" @endif
         alt="{{ $alt ?: $media->alt }}"
         @if ($media->width) width="{{ $media->width }}" height="{{ $media->height }}" @endif
         loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async" @if ($eager) fetchpriority="high" @endif
         {{ $attributes->merge(['class' => 'object-cover '.$class]) }}>
@else
    @php
        // Branded tile while a photo is missing: a calm gradient in the logo colours (varies per item) + the line drawing.
        $palettes = [
            ['var(--color-lagoon-500)', 'var(--color-lagoon-800)'],
            ['var(--color-lagoon-400)', 'var(--color-lagoon-700)'],
            ['var(--color-lagoon-600)', 'var(--color-lagoon-900)'],
            ['var(--color-clay-300)', 'var(--color-clay-500)'],
            ['var(--color-lagoon-300)', 'var(--color-lagoon-600)'],
        ];
        [$from, $to] = $palettes[crc32((string) $alt) % count($palettes)];
    @endphp
    <div {{ $attributes->merge(['class' => 'img-placeholder relative overflow-hidden '.$class]) }} style="--ph-from: {{ $from }}; --ph-to: {{ $to }}" role="img" aria-label="{{ $alt }}">
        <img src="{{ asset('images/logo-mark-white.png') }}" alt="" aria-hidden="true" loading="lazy" class="img-placeholder-art">
        <svg class="img-placeholder-waves" viewBox="0 0 400 60" preserveAspectRatio="none" aria-hidden="true"><path d="M0 30 Q50 10 100 30 T200 30 T300 30 T400 30" /><path d="M0 46 Q50 26 100 46 T200 46 T300 46 T400 46" /></svg>
    </div>
@endif
