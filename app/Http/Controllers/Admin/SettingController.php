<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLogger;
use App\Support\MailSettings;
use App\Support\Money;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Throwable;

class SettingController extends Controller
{
    public const GROUPS = [
        'azienda' => 'Company',
        'contatti' => 'Contacts & WhatsApp',
        'social' => 'Social media',
        'prenotazioni' => 'Bookings & PDF',
        'seo' => 'SEO & analytics',
        'email' => 'Email',
    ];

    public function edit(?string $group = 'azienda')
    {
        $group ??= 'azienda';
        abort_unless(array_key_exists($group, self::GROUPS), 404);

        return view('admin.settings.edit', [
            'group' => $group,
            'groups' => self::GROUPS,
            's' => Settings::all(),
            'currencies' => Money::CURRENCIES,
            'mail' => MailSettings::status(),
            'encryptions' => MailSettings::ENCRYPTIONS,
        ]);
    }

    public function update(Request $request, string $group)
    {
        if ($group === 'email') {
            return $this->updateEmail($request);
        }

        $rules = match ($group) {
            'azienda' => [
                'company_name' => ['required', 'string', 'max:120'],
                'company_tagline' => ['nullable', 'string', 'max:190'],
                'company_legal_name' => ['nullable', 'string', 'max:190'],
                'company_registration' => ['nullable', 'string', 'max:190'],
                'company_email' => ['nullable', 'email', 'max:190'],
                'company_phone' => ['nullable', 'string', 'max:40'],
                'company_address' => ['nullable', 'string', 'max:255'],
                'company_hours' => ['nullable', 'string', 'max:190'],
                'years_experience' => ['nullable', 'integer', 'min:0', 'max:80'],
                'logo_media_id' => ['nullable', 'integer', 'exists:media,id'],
            ],
            'contatti' => [
                'whatsapp_number' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s]{8,20}$/'],
                'whatsapp_default_message' => ['nullable', 'string', 'max:300'],
                'whatsapp_floating_enabled' => ['nullable', 'boolean'],
                'booking_notification_emails' => ['nullable', 'string', 'max:500'],
            ],
            'social' => [
                'social_facebook' => ['nullable', 'url', 'max:255'],
                'social_instagram' => ['nullable', 'url', 'max:255'],
                'social_tiktok' => ['nullable', 'url', 'max:255'],
                'social_youtube' => ['nullable', 'url', 'max:255'],
                'social_tripadvisor' => ['nullable', 'url', 'max:255'],
            ],
            'prenotazioni' => [
                'default_currency' => ['required', Rule::in(array_keys(Money::CURRENCIES))],
                'pdf_terms' => ['nullable', 'string', 'max:5000'],
            ],
            'seo' => [
                'seo_default_title' => ['required', 'string', 'max:120'],
                'seo_default_description' => ['required', 'string', 'max:320'],
                'seo_title_suffix' => ['nullable', 'string', 'max:80'],
                'google_site_verification' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_\-]+$/'],
                'ga4_measurement_id' => ['nullable', 'string', 'max:30', 'regex:/^G-[A-Z0-9]+$/'],
                'default_og_image_id' => ['nullable', 'integer', 'exists:media,id'],
            ],
            default => abort(404),
        };

        $data = $request->validate($rules, [
            'whatsapp_number.regex' => 'Enter the number in international format, e.g. +255 7XX XXX XXX.',
            'ga4_measurement_id.regex' => 'The Google Analytics 4 ID has the format G-XXXXXXXXXX.',
            'google_site_verification.regex' => 'Paste only the code (the "content" value of the meta tag), not the whole tag.',
        ]);

        if ($group === 'contatti') {
            $data['whatsapp_floating_enabled'] = $request->boolean('whatsapp_floating_enabled') ? '1' : '0';
            $emails = preg_split('/[,;\s]+/', (string) ($data['booking_notification_emails'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($emails as $email) {
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return back()->withInput()->withErrors(['booking_notification_emails' => "\"{$email}\" is not a valid email address."]);
                }
            }
            $data['booking_notification_emails'] = implode(', ', $emails);
        }

        Settings::set(array_map(fn ($v) => $v === null ? '' : (string) $v, $data));
        ActivityLogger::log('settings.updated', 'Settings updated: '.self::GROUPS[$group], null, ['keys' => array_keys($data)]);

        return back()->with('success', 'Settings saved.');
    }

    protected function updateEmail(Request $request)
    {
        $on = $request->boolean('mail_enabled');
        $data = $request->validate([
            'mail_enabled' => ['nullable', 'boolean'],
            'mail_host' => [Rule::requiredIf($on), 'nullable', 'string', 'max:190', 'regex:/^[A-Za-z0-9.-]+$/'],
            'mail_port' => [Rule::requiredIf($on), 'nullable', 'integer', 'between:1,65535'],
            'mail_encryption' => ['required', Rule::in(array_keys(MailSettings::ENCRYPTIONS))],
            'mail_username' => [Rule::requiredIf($on), 'nullable', 'string', 'max:190'],
            'mail_password' => [Rule::requiredIf($on && ! MailSettings::hasPassword()), 'nullable', 'string', 'max:255'],
            'mail_from_address' => [Rule::requiredIf($on), 'nullable', 'email', 'max:190'],
            'mail_from_name' => ['nullable', 'string', 'max:120'],
        ], [
            'mail_host.regex' => 'Enter only the server name, e.g. smtp.hostinger.com.',
            'mail_password.required' => 'Enter the password of the mailbox.',
        ]);

        $values = [
            'mail_enabled' => $on ? '1' : '0',
            'mail_host' => trim((string) ($data['mail_host'] ?? '')),
            'mail_port' => (string) ($data['mail_port'] ?? ''),
            'mail_encryption' => $data['mail_encryption'],
            'mail_username' => trim((string) ($data['mail_username'] ?? '')),
            'mail_from_address' => trim((string) ($data['mail_from_address'] ?? '')),
            'mail_from_name' => trim((string) ($data['mail_from_name'] ?? '')),
        ];
        // An empty password field keeps the saved password
        if (filled($data['mail_password'] ?? null)) {
            $values['mail_password_enc'] = Crypt::encryptString($data['mail_password']);
        }

        Settings::set($values);
        ActivityLogger::log('settings.updated', 'Email sending settings updated'.($on ? ' (on)' : ' (off)'), null, ['keys' => array_keys($values)]);

        return back()->with('success', $on ? 'Email settings saved. Send a test email to check them.' : 'Email settings saved (switched off – the .env configuration is used).');
    }

    public function testEmail(Request $request)
    {
        $to = $request->user()->email;

        try {
            Mail::send('emails.test', [], function ($m) use ($to) {
                $m->to($to)->subject('Test email – '.Settings::get('company_name'));
            });
        } catch (Throwable $e) {
            report($e);

            $msg = $e->getMessage();
            $hint = match (true) {
                str_contains($msg, '535') || stripos($msg, 'authenticat') !== false => ' – the username or password is not accepted by the mail server.',
                stripos($msg, 'Connection could not be established') !== false || stripos($msg, 'timed out') !== false => ' – the server name, port or encryption is probably wrong.',
                default => '',
            };

            return back()->with('error', 'Sending failed'.$hint.' Details: '.mb_substr($msg, 0, 300));
        }

        $note = in_array(config('mail.default'), ['log', 'array'], true) ? ' (sending is not switched on: the email was only written to the log, not sent)' : '';

        return back()->with('success', "Test email sent to {$to}{$note}.");
    }
}
