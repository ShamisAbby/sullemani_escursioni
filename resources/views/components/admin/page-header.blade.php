@props(['title', 'subtitle' => null, 'back' => null])
<div class="mb-7 flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        @if ($back)
            <a href="{{ $back }}" class="group mb-2 inline-flex items-center gap-1 text-[0.8125rem] font-medium text-muted hover:text-slate-900">
                <x-icon name="chevron-left" class="size-4 transition-transform group-hover:-translate-x-0.5" /> Back
            </a>
        @endif
        <h1 class="a-h1 truncate">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-1 max-w-3xl text-sm text-muted">{{ $subtitle }}</p>@endif
    </div>
    @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
</div>
