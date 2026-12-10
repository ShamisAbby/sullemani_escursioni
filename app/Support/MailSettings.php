<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Outgoing email (SMTP) configured from Admin → Settings → Email.
 * When switched on, it replaces the MAIL_* values of the .env file.
 * The password is stored encrypted with the application key and never shown again.
 */
class MailSettings
{
    public const ENCRYPTIONS = [
        'ssl' => 'SSL/TLS (port 465)',
        'tls' => 'STARTTLS (port 587)',
        'none' => 'None (not recommended)',
    ];

    public static function enabled(): bool
    {
        return Settings::get('mail_enabled') === '1'
            && Settings::get('mail_host') && Settings::get('mail_username') && Settings::get('mail_password_enc');
    }

    public static function password(): ?string
    {
        try {
            $enc = Settings::get('mail_password_enc');

            return $enc ? Crypt::decryptString($enc) : null;
        } catch (Throwable) {
            return null; // e.g. the application key changed: the password must be entered again
        }
    }

    public static function hasPassword(): bool
    {
        return (bool) Settings::get('mail_password_enc');
    }

    /** Apply the saved settings to Laravel's mail configuration (called on every request). */
    public static function apply(): void
    {
        try {
            if (! static::enabled() || ($password = static::password()) === null) {
                return;
            }

            $encryption = Settings::get('mail_encryption', 'ssl');
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
                'mail.mailers.smtp.host' => Settings::get('mail_host'),
                'mail.mailers.smtp.port' => (int) Settings::get('mail_port', $encryption === 'ssl' ? 465 : 587),
                'mail.mailers.smtp.username' => Settings::get('mail_username'),
                'mail.mailers.smtp.password' => $password,
                'mail.mailers.smtp.timeout' => 20,
                'mail.from.address' => Settings::get('mail_from_address') ?: Settings::get('mail_username'),
                'mail.from.name' => Settings::get('mail_from_name') ?: Settings::get('company_name'),
            ]);
        } catch (Throwable) {
            // Settings table not available yet (fresh install): keep the .env configuration
        }
    }

    /** Where emails are currently sent through, for the admin status box. */
    public static function status(): array
    {
        static::apply();
        $mailer = config('mail.default');

        return [
            'source' => static::enabled() && static::password() !== null ? 'admin' : 'env',
            'mailer' => $mailer,
            'sending' => ! in_array($mailer, ['log', 'array'], true),
            'host' => config('mail.mailers.smtp.host'),
            'port' => config('mail.mailers.smtp.port'),
            'from' => config('mail.from.address'),
            'from_name' => config('mail.from.name'),
            'password_unreadable' => static::hasPassword() && static::password() === null,
        ];
    }
}
