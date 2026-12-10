@props(['seo', 'light' => false])
@if (count($seo->breadcrumbs) > 1)
<nav aria-label="Percorso" {{ $attributes->merge(['class' => 'text-sm']) }}>
    <ol class="flex flex-wrap items-center gap-x-1.5 gap-y-1 {{ $light ? 'text-white/80' : 'text-stone' }}">
        @foreach ($seo->breadcrumbs as $i => [$label, $url])
            <li class="flex items-center gap-1.5">
                @if ($i > 0)<x-icon name="chevron-right" class="size-3.5 opacity-60" />@endif
                @if ($loop->last)
                    <span aria-current="page" class="{{ $light ? 'text-white' : 'text-ink' }}">{{ $label }}</span>
                @else
                    <a href="{{ $url }}" class="hover:underline">{{ $label }}</a>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
@endif
