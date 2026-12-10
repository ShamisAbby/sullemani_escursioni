@php $rb = $errors->getBag('review'); @endphp
<div class="mt-10 rounded-card border border-mist bg-white" x-data="{ open: {{ $rb->any() ? 'true' : 'false' }} }">
    @if (session('review_sent'))
        <div class="p-6" role="status">
            <p class="font-display text-xl text-lagoon-800">Grazie per la tua recensione!</p>
            <p class="mt-2 text-stone">La pubblicheremo dopo una breve verifica da parte del nostro team.</p>
        </div>
    @else
        <button type="button" class="flex w-full items-center justify-between gap-4 p-6 text-left" @click="open = !open" :aria-expanded="open">
            <span>
                <span class="block font-display text-xl text-lagoon-800">Hai partecipato? Lascia una recensione</span>
                <span class="mt-1 block text-sm text-stone">Le recensioni vengono pubblicate dopo la verifica del nostro team.</span>
            </span>
            <x-icon name="chevron-down" class="size-5 shrink-0 transition-transform" x-bind:class="open && 'rotate-180'" />
        </button>
        <form x-show="open" x-collapse x-cloak method="POST" action="{{ $action }}" class="grid gap-4 border-t border-mist p-6 sm:grid-cols-2" data-once novalidate>
            @csrf
            <x-honeypot id="rev" />
            @if (! $tour && isset($tours))
                <div class="sm:col-span-2">
                    <label for="rev-tour" class="field-label">Escursione <span class="font-normal text-stone">(facoltativo)</span></label>
                    <select id="rev-tour" name="tour_id" class="field-input">
                        <option value="">—</option>
                        @foreach ($tours as $t)<option value="{{ $t->id }}" @selected(old('tour_id') == $t->id)>{{ $t->title }}</option>@endforeach
                    </select>
                </div>
            @endif
            <fieldset class="sm:col-span-2" x-data="{ rating: {{ (int) old('rating', 0) }} }">
                <legend class="field-label">Valutazione</legend>
                <div class="flex gap-1" role="radiogroup">
                    @for ($i = 1; $i <= 5; $i++)
                        <label class="cursor-pointer">
                            <input type="radio" name="rating" value="{{ $i }}" class="peer sr-only" x-model.number="rating" @checked(old('rating') == $i)>
                            <span class="sr-only">{{ $i }} {{ $i === 1 ? 'stella' : 'stelle' }}</span>
                            <x-icon name="star" class="size-8 text-clay-500 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-clay-500" x-bind:class="rating >= {{ $i }} ? 'fill-current' : 'opacity-40'" />
                        </label>
                    @endfor
                </div>
                @if ($rb->has('rating'))<p class="field-error">{{ $rb->first('rating') }}</p>@endif
            </fieldset>
            <div>
                <label for="rev-name" class="field-label">Nome</label>
                <input id="rev-name" name="name" value="{{ old('name') }}" class="field-input" maxlength="80" required>
                @if ($rb->has('name'))<p class="field-error">{{ $rb->first('name') }}</p>@endif
            </div>
            <div>
                <label for="rev-email" class="field-label">Email <span class="font-normal text-stone">(non sarà pubblicata)</span></label>
                <input id="rev-email" type="email" name="email" value="{{ old('email') }}" class="field-input" required>
                @if ($rb->has('email'))<p class="field-error">{{ $rb->first('email') }}</p>@endif
            </div>
            <div>
                <label for="rev-country" class="field-label">Città o paese <span class="font-normal text-stone">(facoltativo)</span></label>
                <input id="rev-country" name="country" value="{{ old('country') }}" class="field-input" maxlength="80">
            </div>
            <div>
                <label for="rev-date" class="field-label">Mese del viaggio <span class="font-normal text-stone">(facoltativo)</span></label>
                <input id="rev-date" type="month" name="travel_date" value="{{ old('travel_date') }}" max="{{ now()->format('Y-m') }}" class="field-input">
                @if ($rb->has('travel_date'))<p class="field-error">{{ $rb->first('travel_date') }}</p>@endif
            </div>
            <div class="sm:col-span-2">
                <label for="rev-title" class="field-label">Titolo</label>
                <input id="rev-title" name="title" value="{{ old('title') }}" class="field-input" maxlength="150" required>
                @if ($rb->has('title'))<p class="field-error">{{ $rb->first('title') }}</p>@endif
            </div>
            <div class="sm:col-span-2">
                <label for="rev-body" class="field-label">La tua esperienza</label>
                <textarea id="rev-body" name="body" rows="5" class="field-input" maxlength="3000" required>{{ old('body') }}</textarea>
                @if ($rb->has('body'))<p class="field-error">{{ $rb->first('body') }}</p>@endif
            </div>
            <div class="sm:col-span-2">
                <label class="flex gap-2.5 text-sm text-stone">
                    <input type="checkbox" name="privacy" value="1" class="mt-0.5 size-4 shrink-0 accent-lagoon-500" required>
                    <span>Acconsento alla pubblicazione della recensione con il nome indicato e al trattamento dei dati secondo l'informativa sulla privacy.</span>
                </label>
                @if ($rb->has('privacy'))<p class="field-error">{{ $rb->first('privacy') }}</p>@endif
                @if ($rb->has('form'))<p class="field-error">{{ $rb->first('form') }}</p>@endif
            </div>
            <div class="sm:col-span-2">
                <button class="btn btn-teal" data-loading-text="Invio in corso…">Invia la recensione</button>
            </div>
        </form>
    @endif
</div>
