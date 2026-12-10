@extends('layouts.admin')
@section('title', 'Settings')
@section('content')
<x-admin.page-header title="Settings" subtitle="Information used across the website, emails and PDFs. Do not enter unverified details." />
<div class="mb-5 flex flex-wrap gap-1 border-b border-line">
    @foreach ($groups as $key => $label)
        <a href="{{ route('admin.settings.edit', $key) }}" class="a-tab border-b-2 px-3 py-2 text-sm font-medium {{ $group === $key ? 'border-lagoon-600 text-lagoon-700' : 'border-transparent text-muted hover:text-slate-800' }}">{{ $label }}</a>
    @endforeach
</div>

@if ($group === 'email')
    @php
        // Suggested values for a Hostinger mailbox, used only while the fields are still empty
        $suggestUser = $s['mail_username'] ?: ($s['company_email'] ?: 'info@sullemaniescursionizanzibar.com');
        $hasPassword = \App\Support\MailSettings::hasPassword();
    @endphp
    <div class="grid max-w-5xl gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <form method="POST" action="{{ route('admin.settings.update', 'email') }}" class="a-card a-card-pad space-y-5" x-data="{ on: {{ old('mail_enabled', $s['mail_enabled']) === '1' ? 'true' : 'false' }}, enc: @js(old('mail_encryption', $s['mail_encryption'] ?: 'ssl')), port: @js((string) old('mail_port', $s['mail_port'] ?: '465')) }">
            @csrf @method('PUT')
            <div>
                <h2 class="a-section-title">Outgoing email (SMTP)</h2>
                <p class="mt-1 text-sm text-muted">Used for booking confirmations, PDFs and notifications. Copy the values from hPanel → Emails → your mailbox → <em>Configuration settings</em> (Outgoing server, SMTP).</p>
            </div>

            <label class="flex items-start gap-3 rounded-xl border border-line bg-canvas px-4 py-3">
                <input type="hidden" name="mail_enabled" value="0">
                <input type="checkbox" name="mail_enabled" value="1" x-model="on" class="mt-0.5 size-4 rounded border-slate-300 accent-lagoon-600">
                <span class="text-sm"><span class="font-semibold text-slate-900">Send emails with these settings</span><span class="block text-xs text-muted">When off, the server's .env configuration is used.</span></span>
            </label>

            <div class="grid gap-5 sm:grid-cols-[minmax(0,1fr)_8rem]">
                <x-admin.input name="mail_host" label="SMTP server" :value="$s['mail_host'] ?: 'smtp.hostinger.com'" placeholder="smtp.hostinger.com" autocomplete="off" />
                <x-admin.input name="mail_port" label="Port" type="number" :value="$s['mail_port'] ?: '465'" x-model="port" min="1" max="65535" />
            </div>
            <x-admin.select name="mail_encryption" label="Encryption (TLS/SSL)" :options="$encryptions" :value="$s['mail_encryption'] ?: 'ssl'" x-model="enc"
                x-on:change="if (enc === 'ssl' && port === '587') port = '465'; if (enc === 'tls' && port === '465') port = '587'" help="Hostinger: SSL/TLS with port 465." />

            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.input name="mail_username" label="Username (email address)" :value="$suggestUser" placeholder="info@yourdomain.com" autocomplete="off" />
                <div>
                    <label for="f_mail_password" class="a-label">Password</label>
                    <div class="relative" x-data="{ show: false }">
                        <input id="f_mail_password" :type="show ? 'text' : 'password'" name="mail_password" value="" autocomplete="new-password" class="a-input pr-16"
                               placeholder="{{ $hasPassword ? '•••••••• saved – leave empty to keep' : 'Mailbox password' }}">
                        <button type="button" @click="show = !show" class="absolute inset-y-0 right-2 my-auto h-7 rounded-md px-2 text-xs font-medium text-muted hover:bg-canvas hover:text-slate-800" x-text="show ? 'Hide' : 'Show'"></button>
                    </div>
                    <p class="a-help">{{ $hasPassword ? 'A password is saved (encrypted). It is never shown again.' : 'Stored encrypted. It is never shown again after saving.' }}</p>
                    @error('mail_password')<p class="a-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.input name="mail_from_address" label="Sender address" type="email" :value="$s['mail_from_address'] ?: $suggestUser" help="Usually the same as the username." />
                <x-admin.input name="mail_from_name" label="Sender name" :value="$s['mail_from_name'] ?: $s['company_name']" />
            </div>

            <div class="a-savebar flex flex-wrap items-center gap-3 border-t border-line pt-5">
                <button class="a-btn a-btn-primary">Save email settings</button>
                <span class="text-xs text-muted" x-show="!on" x-cloak>Sending with these settings is switched off.</span>
            </div>
        </form>

        <aside class="space-y-4">
            <div class="a-card a-card-pad text-sm">
                <h2 class="a-section-title">Current status</h2>
                <div class="mt-3 flex items-center gap-2">
                    <span class="size-2.5 rounded-full {{ $mail['sending'] ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                    <span class="font-semibold text-slate-900">{{ $mail['sending'] ? 'Emails are being sent' : 'Emails are NOT being sent' }}</span>
                </div>
                <dl class="mt-3 space-y-2 text-xs">
                    <div><dt class="text-muted">Using</dt><dd class="font-medium text-slate-800">{{ $mail['source'] === 'admin' ? 'These admin settings' : 'Server .env file ('.$mail['mailer'].')' }}</dd></div>
                    @if ($mail['sending'])
                        <div><dt class="text-muted">Server</dt><dd class="font-medium text-slate-800">{{ $mail['host'] }}:{{ $mail['port'] }}</dd></div>
                    @endif
                    <div><dt class="text-muted">Sender</dt><dd class="break-all font-medium text-slate-800">{{ $mail['from_name'] }} &lt;{{ $mail['from'] }}&gt;</dd></div>
                </dl>
                @if ($mail['password_unreadable'])
                    <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">The saved password can no longer be read (the application key changed). Enter it again.</p>
                @endif
            </div>
            <div class="a-card a-card-pad text-sm">
                <h2 class="a-section-title">Test</h2>
                <p class="mt-1 text-xs text-muted">Save first, then send a test message to your own address.</p>
                <form method="POST" action="{{ route('admin.settings.test-email') }}" class="mt-3">@csrf<button class="a-btn a-btn-secondary w-full">Send test email</button></form>
                <p class="mt-2 break-all text-xs text-muted">To: {{ auth()->user()->email }}</p>
            </div>
        </aside>
    </div>
@else
<form method="POST" action="{{ route('admin.settings.update', $group) }}" class="a-card a-card-pad max-w-3xl space-y-5">
    @csrf @method('PUT')
    @switch($group)
        @case('azienda')
            <x-admin.input name="company_name" label="Trading name" :value="$s['company_name']" required />
            <x-admin.input name="company_tagline" label="Short description (footer, Italian)" :value="$s['company_tagline']" />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.input name="company_legal_name" label="Legal company name" :value="$s['company_legal_name']" help="Shown in the footer and PDF, if set." />
                <x-admin.input name="company_registration" label="Licence / registration no." :value="$s['company_registration']" />
                <x-admin.input name="company_email" type="email" label="Public email" :value="$s['company_email']" />
                <x-admin.input name="company_phone" label="Public phone" :value="$s['company_phone']" help="International format, e.g. +255 …" />
            </div>
            <x-admin.input name="company_address" label="Address" :value="$s['company_address']" />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.input name="company_hours" label="Contact hours (Italian)" :value="$s['company_hours']" />
                <x-admin.input name="years_experience" type="number" min="0" label="Years of experience" :value="$s['years_experience']" />
            </div>
            @break
        @case('contatti')
            <x-admin.input name="whatsapp_number" label="WhatsApp Business number" :value="$s['whatsapp_number']" help="International format with country code, e.g. +255 777 123 456. If empty, WhatsApp buttons are hidden." />
            <x-admin.textarea name="whatsapp_default_message" label="Pre-filled WhatsApp message (Italian)" :value="$s['whatsapp_default_message']" rows="2" />
            <x-admin.checkbox name="whatsapp_floating_enabled" label="Show the floating WhatsApp button (bottom right)" :checked="$s['whatsapp_floating_enabled'] === '1'" />
            <x-admin.textarea name="booking_notification_emails" label="Emails that receive booking and inquiry notifications" :value="$s['booking_notification_emails']" rows="2" help="Comma separated. These shared addresses always receive new bookings and inquiries. Each admin can also subscribe their own address in «My profile → Email notifications»." />
            @break
        @case('social')
            @foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'tripadvisor' => 'Tripadvisor'] as $k => $l)
                <x-admin.input :name="'social_'.$k" type="url" :label="$l" :value="$s['social_'.$k]" placeholder="https://" />
            @endforeach
            @break
        @case('prenotazioni')
            <x-admin.select name="default_currency" label="Default currency for new tours" :options="$currencies" :value="$s['default_currency']" />
            <x-admin.textarea name="pdf_terms" label="Terms printed on the PDF confirmation (Italian)" :value="$s['pdf_terms']" rows="8" help="Only enter real terms (payment, cancellation…)." />
            @break
        @case('seo')
            <x-admin.input name="seo_default_title" label="Homepage title (Italian)" :value="$s['seo_default_title']" required />
            <x-admin.textarea name="seo_default_description" label="Homepage meta description (Italian)" :value="$s['seo_default_description']" rows="3" required />
            <x-admin.input name="seo_title_suffix" label="Title suffix" :value="$s['seo_title_suffix']" help="Added to page titles when there is room, e.g. « | Sullemani Escursioni Zanzibar»." />
            <x-admin.media-picker name="default_og_image_id" label="Default social sharing image" :media="$s['default_og_image_id'] ? \App\Models\Media::find($s['default_og_image_id']) : null" />
            <x-admin.input name="google_site_verification" label="Google Search Console verification code" :value="$s['google_site_verification']" help="Only the «content» value of the HTML meta tag." />
            <x-admin.input name="ga4_measurement_id" label="Google Analytics 4 ID" :value="$s['ga4_measurement_id']" help="Format G-XXXXXXXXXX. Analytics only start after the visitor consents (cookie banner)." />
            @break
    @endswitch
    <button class="a-btn a-btn-primary">Save</button>
</form>
@endif
@endsection
