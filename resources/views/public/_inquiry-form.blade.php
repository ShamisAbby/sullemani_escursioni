{{--
  Shared contact / quote form.
  $prefix keeps ids unique when two forms are on the same page (contact page + quote popup):
  old values and errors are only shown in the form that was actually submitted.
--}}
@php
    $p = $prefix ?? 'inq';
    $mine = old('_form', $p) === $p;
    $val = fn ($key, $default = null) => $mine ? old($key, $default) : $default;
    $err = fn ($key) => $mine ? $errors->first($key) : null;
    $compact = $compact ?? false;
@endphp
<form method="POST" action="{{ $action }}" class="grid gap-x-5 {{ $compact ? 'gap-y-4' : 'gap-y-5' }} sm:grid-cols-2" data-once novalidate>
    @csrf
    <input type="hidden" name="_form" value="{{ $p }}">
    <x-honeypot :id="$p" />
    <div>
        <label for="{{ $p }}-name" class="field-label">Nome e cognome</label>
        <input id="{{ $p }}-name" name="name" value="{{ $val('name') }}" autocomplete="name" class="field-input" required maxlength="120">
        @if ($e = $err('name'))<p class="field-error">{{ $e }}</p>@endif
    </div>
    <div>
        <label for="{{ $p }}-email" class="field-label">Email</label>
        <input id="{{ $p }}-email" type="email" name="email" value="{{ $val('email') }}" autocomplete="email" class="field-input" required>
        @if ($e = $err('email'))<p class="field-error">{{ $e }}</p>@endif
    </div>
    <div>
        <label for="{{ $p }}-phone" class="field-label">Telefono / WhatsApp <span class="font-normal text-stone">(facoltativo)</span></label>
        <input id="{{ $p }}-phone" type="tel" name="phone" value="{{ $val('phone') }}" autocomplete="tel" placeholder="+39 …" class="field-input">
        @if ($e = $err('phone'))<p class="field-error">{{ $e }}</p>@endif
    </div>
    <div>
        <label for="{{ $p }}-tour" class="field-label">Escursione di interesse <span class="font-normal text-stone">(facoltativo)</span></label>
        <select id="{{ $p }}-tour" name="tour_id" class="field-input" data-search-placeholder="Cerca un'escursione…">
            <option value="">Non ho ancora deciso</option>
            @foreach ($tours as $t)
                <option value="{{ $t->id }}" @selected((int) $val('tour_id', $selectedTour ?? 0) === $t->id)>{{ $t->title }}</option>
            @endforeach
        </select>
        @if ($e = $err('tour_id'))<p class="field-error">{{ $e }}</p>@endif
    </div>
    <div>
        <label for="{{ $p }}-dates" class="field-label">Date preferite <span class="font-normal text-stone">(facoltativo)</span></label>
        <input id="{{ $p }}-dates" name="preferred_dates" value="{{ $val('preferred_dates') }}" placeholder="Es. dal 10 al 17 febbraio" class="field-input" maxlength="120">
        @if ($e = $err('preferred_dates'))<p class="field-error">{{ $e }}</p>@endif
    </div>
    <div>
        <label for="{{ $p }}-travelers" class="field-label">Numero di viaggiatori <span class="font-normal text-stone">(facoltativo)</span></label>
        <input id="{{ $p }}-travelers" type="number" inputmode="numeric" name="travelers" min="1" max="200" value="{{ $val('travelers') }}" class="field-input">
        @if ($e = $err('travelers'))<p class="field-error">{{ $e }}</p>@endif
    </div>
    <div class="sm:col-span-2">
        <label for="{{ $p }}-message" class="field-label">Messaggio</label>
        <textarea id="{{ $p }}-message" name="message" rows="{{ $compact ? 4 : 6 }}" class="field-input" required maxlength="4000" placeholder="{{ $placeholder ?? 'Raccontaci cosa vorresti fare, dove alloggi e qualsiasi esigenza particolare.' }}">{{ $val('message') }}</textarea>
        @if ($e = $err('message'))<p class="field-error">{{ $e }}</p>@endif
    </div>
    <div class="sm:col-span-2">
        <label class="flex gap-2.5 text-sm text-stone">
            <input type="checkbox" name="privacy" value="1" class="mt-0.5 size-4 shrink-0 accent-lagoon-500" @checked($val('privacy')) required>
            <span>Ho letto l'@if (\App\Models\Page::published()->where('slug', 'privacy-policy')->exists())<a href="{{ route('pages.show', 'privacy-policy') }}" target="_blank" class="text-lagoon-600 underline">informativa sulla privacy</a>@else informativa sulla privacy @endif e acconsento al trattamento dei miei dati per ricevere una risposta.</span>
        </label>
        @if ($e = $err('privacy'))<p class="field-error">{{ $e }}</p>@endif
    </div>
    <div class="sm:col-span-2">
        <button class="btn btn-primary {{ $compact ? 'w-full sm:w-auto' : '' }}" data-loading-text="Invio in corso…">{{ $submit ?? 'Invia il messaggio' }}</button>
    </div>
</form>
