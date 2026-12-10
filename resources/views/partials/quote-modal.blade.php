{{--
  «Richiedi un preventivo» popup. Every link to /richiedi-preventivo opens it (see resources/js/app.js);
  the page /richiedi-preventivo still works on its own (direct visits, search engines, no JavaScript).
--}}
@php
    $quoteTours = \App\Models\Tour::published()->ordered()->get(['id', 'title']);
    $reopen = $errors->any() && old('_form') === 'qm';
@endphp
<div x-data="quoteModal(@js($reopen))" @open-quote.window="show($event.detail)" @keydown.escape.window="close()">
    <div x-cloak x-show="open" class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-6" role="dialog" aria-modal="true" aria-labelledby="qm-title">
        <div class="absolute inset-0 bg-lagoon-900/60" x-show="open" x-transition.opacity.duration.250ms @click="close()"></div>

        <div x-show="open" x-trap.inert.noscroll="open"
             x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 translate-y-8 sm:translate-y-4 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 translate-y-6 sm:translate-y-2"
             class="relative flex max-h-[94vh] w-full max-w-4xl flex-col overflow-hidden rounded-t-[1.75rem] bg-white shadow-2xl sm:max-h-[90vh] sm:rounded-[1.75rem] lg:flex-row">

            {{-- Side panel --}}
            <aside class="relative isolate hidden shrink-0 overflow-hidden bg-lagoon-800 p-8 text-white lg:flex lg:w-[17rem] lg:flex-col">
                <div class="absolute -right-20 -top-20 -z-10 size-64 rounded-full bg-lagoon-500/30 blur-3xl"></div>
                <img src="{{ asset('images/logo-mark-white.png') }}" alt="" aria-hidden="true" class="absolute -bottom-10 -left-10 -z-10 w-56 opacity-[0.08]">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-clay-300">Senza impegno</p>
                <p class="mt-3 font-display text-2xl leading-tight">Cosa succede dopo</p>
                <ol class="mt-7 space-y-6">
                    @foreach ([
                        ['Riceviamo la richiesta', 'Ti arriva subito un\'email di conferma.'],
                        ['Verifichiamo la disponibilità', 'Controlliamo date e servizi per il tuo gruppo.'],
                        ['Ti inviamo la proposta', 'Con prezzi e dettagli, via email o WhatsApp.'],
                    ] as $i => [$title, $text])
                        <li class="flex gap-3.5">
                            <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-clay-500 text-sm font-semibold">{{ $i + 1 }}</span>
                            <span><span class="block text-sm font-semibold">{{ $title }}</span><span class="mt-0.5 block text-sm text-lagoon-100/75">{{ $text }}</span></span>
                        </li>
                    @endforeach
                </ol>
                <p class="mt-auto flex items-center gap-2 pt-8 text-xs text-lagoon-100/70"><x-icon name="shield" class="size-4" /> Nessun pagamento online</p>
            </aside>

            {{-- Form --}}
            <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
                <div class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-mist bg-white px-6 py-5 sm:px-8">
                    <div>
                        <h2 id="qm-title" class="text-2xl text-lagoon-800 sm:text-[1.7rem]">Richiedi un preventivo</h2>
                        <p class="mt-1 text-sm text-stone">Indicaci escursioni, date e numero di viaggiatori: ti rispondiamo personalmente.</p>
                    </div>
                    <button type="button" @click="close()" class="-mr-2 inline-flex size-10 shrink-0 items-center justify-center rounded-full text-stone transition-colors hover:bg-foam hover:text-ink" aria-label="Chiudi">
                        <x-icon name="x" class="size-5" />
                    </button>
                </div>
                <div class="px-6 pb-8 pt-6 sm:px-8" x-ref="body">
                    @include('public._inquiry-form', [
                        'prefix' => 'qm',
                        'compact' => true,
                        'action' => route('quote.store'),
                        'tours' => $quoteTours,
                        'selectedTour' => null,
                        'submit' => 'Richiedi il preventivo',
                        'placeholder' => 'Es. siamo in due, alloggiamo a Kiwengwa dal 3 al 12 marzo e vorremmo fare Safari Blue e un safari di un giorno.',
                    ])
                </div>
            </div>
        </div>
    </div>
</div>
