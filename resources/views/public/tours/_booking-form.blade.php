@php
    $p = $formId;
    $companyEmail = \App\Support\Settings::get('company_email');
    $stepNames = [1 => 'Escursione', 2 => 'I tuoi dati', 3 => 'Conferma'];
@endphp
<div class="rounded-card border border-mist bg-white">
    <div class="border-b border-mist p-5">
        <p class="text-sm text-stone">{{ $tour->title }}</p>
        <div class="mt-1">
            <template x-if="price !== null && price !== undefined">
                <p data-flash-price class="-mx-1 px-1"><span class="font-display text-3xl text-lagoon-800" x-text="(fromPrice ? 'da ' : '') + money(price)"></span> <span class="text-sm text-stone" x-text="basisLabel"></span></p>
            </template>
            <template x-if="price === null || price === undefined">
                <p class="font-display text-2xl text-lagoon-800">Prezzo su richiesta</p>
            </template>
        </div>
        @if ($tour->price_note)<p class="mt-1 text-xs text-stone">{{ $tour->price_note }}</p>@endif
        @if ($tour->child_price_note)<p class="mt-1 text-xs text-stone">{{ $tour->child_price_note }}</p>@endif
    </div>

    <form method="POST" action="{{ route('bookings.store', $tour) }}" class="p-5" data-once data-booking-form data-form-id="{{ $p }}" novalidate>
        @csrf
        <x-honeypot :id="$p" />

        {{-- ===== Progress ===== --}}
        <ol class="bw-steps mb-5 grid grid-cols-3 gap-2" aria-label="Passaggi della prenotazione">
            @foreach ($stepNames as $n => $label)
                <li>
                    <button type="button" class="bw-step group w-full text-left" @click="goTo('{{ $p }}', {{ $n }}, $el.closest('form'))"
                            :disabled="steps['{{ $p }}'] < {{ $n }}"
                            :class="{ 'is-active': steps['{{ $p }}'] === {{ $n }}, 'is-done': steps['{{ $p }}'] > {{ $n }} }"
                            :aria-current="steps['{{ $p }}'] === {{ $n }} ? 'step' : null">
                        <span class="bw-step__bar"></span>
                        <span class="mt-2 flex items-center gap-1.5">
                            <span class="bw-step__num">
                                <span x-show="steps['{{ $p }}'] <= {{ $n }}">{{ $n }}</span>
                                <svg x-show="steps['{{ $p }}'] > {{ $n }}" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" class="size-3"><path d="M5 12.5 10 17.5 19 7"/></svg>
                            </span>
                            <span class="bw-step__label">{{ $label }}</span>
                        </span>
                    </button>
                </li>
            @endforeach
        </ol>

        {{-- ===== Step 1: excursion ===== --}}
        <div x-show="steps['{{ $p }}'] === 1" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-x-2" x-transition:enter-end="opacity-100 translate-x-0" class="space-y-4" data-step="1">
            @if ($options->isNotEmpty())
                <div>
                    <label for="{{ $p }}-option" class="field-label">Opzione</label>
                    <select id="{{ $p }}-option" name="tour_option_id" x-model="optionId" class="field-input" required>
                        @foreach ($options as $opt)
                            <option value="{{ $opt['id'] }}">{{ $opt['name'] }}</option>
                        @endforeach
                    </select>
                    @error('tour_option_id')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            @endif

            <div>
                <label for="{{ $p }}-date" class="field-label">Data preferita</label>
                <input id="{{ $p }}-date" type="date" name="travel_date" x-model="date" min="{{ $minDate }}" class="field-input" required>
                @error('travel_date')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                @foreach (['adults' => ['Adulti', 1], 'children' => ['Bambini', 0]] as $field => [$label, $min])
                    <div>
                        <label for="{{ $p }}-{{ $field }}" class="field-label">{{ $label }}</label>
                        <div class="flex items-center rounded-md border border-mist bg-white">
                            <button type="button" class="inline-flex size-10 items-center justify-center text-lg text-lagoon-700 hover:bg-foam" @click="dec('{{ $field }}', {{ $min }})" aria-label="Diminuisci {{ mb_strtolower($label) }}">−</button>
                            <input id="{{ $p }}-{{ $field }}" type="number" inputmode="numeric" name="{{ $field }}" x-model.number="{{ $field }}" min="{{ $min }}" max="60" class="w-full border-0 bg-transparent p-0 text-center text-base focus:ring-0 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none">
                            <button type="button" class="inline-flex size-10 items-center justify-center text-lg text-lagoon-700 hover:bg-foam" @click="inc('{{ $field }}')" aria-label="Aumenta {{ mb_strtolower($label) }}">+</button>
                        </div>
                    </div>
                @endforeach
            </div>
            @error('adults')<p class="field-error -mt-2">{{ $message }}</p>@enderror

            <template x-if="total !== null && price !== null">
                <div class="flex items-baseline justify-between rounded-md bg-lagoon-50 px-3 py-2.5 text-sm" data-flash-total>
                    <span class="text-stone">Totale indicativo</span>
                    <span class="font-semibold text-lagoon-800" x-text="money(total)"></span>
                </div>
            </template>
            <template x-if="price !== null && total === null">
                <p class="rounded-md bg-lagoon-50 px-3 py-2.5 text-sm text-stone" x-text="totalNote"></p>
            </template>

            <button type="button" class="btn btn-primary w-full" @click="next('{{ $p }}', $el.closest('form'))">Continua <x-icon name="arrow-right" class="size-4" /></button>
        </div>

        {{-- ===== Step 2: contact details ===== --}}
        <div x-show="steps['{{ $p }}'] === 2" x-cloak x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-x-2" x-transition:enter-end="opacity-100 translate-x-0" class="space-y-3.5" data-step="2">
            <div>
                <label for="{{ $p }}-name" class="field-label">Nome e cognome</label>
                <input id="{{ $p }}-name" name="full_name" x-model="contact.full_name" autocomplete="name" class="field-input" required maxlength="120">
                @error('full_name')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="{{ $p }}-email" class="field-label">Email</label>
                <input id="{{ $p }}-email" type="email" name="email" x-model="contact.email" autocomplete="email" inputmode="email" class="field-input" required>
                @error('email')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="{{ $p }}-phone" class="field-label">Telefono / WhatsApp</label>
                <input id="{{ $p }}-phone" type="tel" name="phone" x-model="contact.phone" autocomplete="tel" placeholder="+39 …" class="field-input" required>
                @error('phone')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-1">
                <div>
                    <label for="{{ $p }}-country" class="field-label">Paese di residenza <span class="font-normal text-stone">(facoltativo)</span></label>
                    <input id="{{ $p }}-country" name="country" value="{{ old('country', 'Italia') }}" autocomplete="country-name" class="field-input" maxlength="80">
                </div>
                <div>
                    <label for="{{ $p }}-pickup" class="field-label">Hotel o zona <span class="font-normal text-stone">(facoltativo)</span></label>
                    <input id="{{ $p }}-pickup" name="pickup_location" value="{{ old('pickup_location') }}" class="field-input" maxlength="190" placeholder="Es. Nungwi, Paje, Stone Town…">
                    @error('pickup_location')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <fieldset>
                <legend class="field-label">Come preferisci essere contattato?</legend>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (\App\Models\Booking::CONTACT_METHODS as $value => $label)
                        <label class="bw-choice">
                            <input type="radio" name="preferred_contact" value="{{ $value }}" class="peer sr-only" @checked(old('preferred_contact', 'whatsapp') === $value)>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="flex gap-2 pt-1">
                <button type="button" class="btn btn-outline px-4" @click="back('{{ $p }}', $el.closest('form'))" aria-label="Indietro"><x-icon name="chevron-left" class="size-4" /></button>
                <button type="button" class="btn btn-primary flex-1" @click="next('{{ $p }}', $el.closest('form'))">Continua <x-icon name="arrow-right" class="size-4" /></button>
            </div>
        </div>

        {{-- ===== Step 3: summary & send ===== --}}
        <div x-show="steps['{{ $p }}'] === 3" x-cloak x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-x-2" x-transition:enter-end="opacity-100 translate-x-0" class="space-y-4" data-step="3">
            <div class="overflow-hidden rounded-md border border-mist text-sm">
                <div class="flex items-start justify-between gap-3 bg-foam px-3.5 py-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wider text-lagoon-600">La tua escursione</p>
                        <p class="mt-0.5 font-medium text-ink" x-text="option ? option.name : @js($tour->title)"></p>
                        <p class="text-stone"><span x-text="formatLongDate(date)"></span> · <span x-text="peopleText"></span></p>
                    </div>
                    <button type="button" class="shrink-0 text-xs font-semibold text-lagoon-600 hover:underline" @click="goTo('{{ $p }}', 1, $el.closest('form'))">Modifica</button>
                </div>
                <div class="flex items-start justify-between gap-3 border-t border-mist px-3.5 py-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wider text-lagoon-600">I tuoi dati</p>
                        <p class="mt-0.5 truncate font-medium text-ink" x-text="contact.full_name"></p>
                        <p class="truncate text-stone" x-text="contact.email"></p>
                        <p class="truncate text-stone" x-text="contact.phone"></p>
                    </div>
                    <button type="button" class="shrink-0 text-xs font-semibold text-lagoon-600 hover:underline" @click="goTo('{{ $p }}', 2, $el.closest('form'))">Modifica</button>
                </div>
                <div class="flex items-baseline justify-between border-t border-mist bg-lagoon-50 px-3.5 py-2.5">
                    <span class="text-stone">Totale indicativo</span>
                    <span class="font-semibold text-lagoon-800" x-text="total !== null && price !== null ? money(total) : 'Su richiesta'"></span>
                </div>
            </div>

            <div>
                <label for="{{ $p }}-requests" class="field-label">Richieste particolari <span class="font-normal text-stone">(facoltativo)</span></label>
                <textarea id="{{ $p }}-requests" name="special_requests" rows="3" class="field-input" maxlength="2000" placeholder="Allergie, età dei bambini, orario preferito…">{{ old('special_requests') }}</textarea>
            </div>

            <div>
                <label class="flex gap-2.5 text-sm text-stone">
                    <input type="checkbox" name="privacy" value="1" class="mt-0.5 size-4 shrink-0 accent-lagoon-500" @checked(old('privacy')) required>
                    <span>Ho letto l'@if (\App\Models\Page::published()->where('slug', 'privacy-policy')->exists())<a href="{{ route('pages.show', 'privacy-policy') }}" target="_blank" class="text-lagoon-600 underline">informativa sulla privacy</a>@else informativa sulla privacy @endif e acconsento al trattamento dei miei dati per gestire la richiesta.</span>
                </label>
                @error('privacy')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="flex gap-2">
                <button type="button" class="btn btn-outline px-4" @click="back('{{ $p }}', $el.closest('form'))" aria-label="Indietro"><x-icon name="chevron-left" class="size-4" /></button>
                <button type="submit" class="btn btn-primary flex-1" data-loading-text="Invio in corso…">Invia richiesta</button>
            </div>
            <p class="text-center text-xs text-stone">Nessun pagamento ora: ti confermiamo la disponibilità prima di qualsiasi impegno.</p>
        </div>
    </form>

    <div class="space-y-2 border-t border-mist p-5">
        <a href="{{ route('quote', ['tour' => $tour->id]) }}" class="btn btn-outline w-full py-2.5 text-[0.95rem]">Richiedi un preventivo</a>
        <template x-if="whatsappUrl">
            <a :href="whatsappUrl" target="_blank" rel="noopener" class="btn btn-whatsapp w-full py-2.5 text-[0.95rem]"><x-icon name="whatsapp" /> Prenota su WhatsApp</a>
        </template>
        @if ($companyEmail)
            <a href="mailto:{{ $companyEmail }}?subject={{ rawurlencode('Informazioni: '.$tour->title) }}" class="flex items-center justify-center gap-2 py-1.5 text-sm font-medium text-lagoon-600 hover:underline"><x-icon name="mail" class="size-4" /> Scrivici via email</a>
        @endif
    </div>
</div>
