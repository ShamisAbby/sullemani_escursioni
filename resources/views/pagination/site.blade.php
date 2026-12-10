{{-- Pagination used on both the website (Italian) and the admin (English). --}}
@php
    $it = app()->getLocale() === 'it';
    $prev = $it ? 'Precedente' : 'Previous';
    $next = $it ? 'Successiva' : 'Next';
@endphp
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ $it ? 'Paginazione' : 'Pagination' }}" class="flex flex-col items-center justify-between gap-4 sm:flex-row">
        <p class="text-sm text-slate-500">
            @if ($paginator->firstItem())
                {{ $it ? 'Risultati' : 'Showing' }} <span class="font-semibold text-slate-800">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
                {{ $it ? 'di' : 'of' }} <span class="font-semibold text-slate-800">{{ $paginator->total() }}</span>
            @endif
        </p>

        <div class="flex flex-wrap items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="inline-flex h-10 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-4 text-sm font-medium text-slate-300" aria-disabled="true">
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>{{ $prev }}
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex h-10 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:border-lagoon-300 hover:bg-lagoon-50 hover:text-lagoon-800">
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>{{ $prev }}
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="hidden h-10 min-w-10 items-center justify-center px-1 text-sm text-slate-400 sm:inline-flex">…</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="hidden h-10 min-w-10 items-center justify-center rounded-full bg-lagoon-600 px-3 text-sm font-semibold text-white sm:inline-flex">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="hidden h-10 min-w-10 items-center justify-center rounded-full border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 transition-colors hover:border-lagoon-300 hover:bg-lagoon-50 hover:text-lagoon-800 sm:inline-flex" aria-label="{{ $it ? 'Pagina' : 'Page' }} {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex h-10 items-center gap-1.5 rounded-full bg-lagoon-600 px-4 text-sm font-semibold text-white transition-colors hover:bg-lagoon-700">
                    {{ $next }}<svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            @else
                <span class="inline-flex h-10 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-4 text-sm font-medium text-slate-300" aria-disabled="true">
                    {{ $next }}<svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </span>
            @endif
        </div>
    </nav>
@endif
