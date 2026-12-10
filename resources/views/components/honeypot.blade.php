{{-- Anti-spam: hidden field + signed timestamp (see App\Support\SpamGuard) --}}
<div class="hidden" aria-hidden="true">
    <label for="{{ \App\Support\SpamGuard::HONEYPOT }}-{{ $attributes->get('id', 'f') }}">Lascia vuoto questo campo</label>
    <input type="text" name="{{ \App\Support\SpamGuard::HONEYPOT }}" id="{{ \App\Support\SpamGuard::HONEYPOT }}-{{ $attributes->get('id', 'f') }}" tabindex="-1" autocomplete="off" value="">
</div>
<input type="hidden" name="{{ \App\Support\SpamGuard::TIMESTAMP }}" value="{{ \App\Support\SpamGuard::token() }}">
@if ($errors->has('form') && old('_form', $attributes->get('id', 'f')) === $attributes->get('id', 'f'))
    <p class="mb-4 rounded-md bg-clay-50 px-4 py-3 text-sm text-clay-700 sm:col-span-2" role="alert">{{ $errors->first('form') }}</p>
@endif
