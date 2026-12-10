<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Website-wide settings editable from /admin/impostazioni.
 * Values are cached and the cache is cleared on every save.
 */
class Settings
{
    public const CACHE_KEY = 'site_settings.v1';

    /** Default values used until an administrator changes them. Never put secrets here. */
    public const DEFAULTS = [
        'company_name' => 'Sullemani Escursioni Zanzibar',
        'company_tagline' => 'Escursioni, tour e safari a Zanzibar e in Tanzania',
        'company_legal_name' => '',
        'company_email' => '',
        'company_phone' => '',
        'company_address' => '',
        'company_registration' => '',
        'company_hours' => '',
        'years_experience' => '12',
        'whatsapp_number' => '',
        'whatsapp_default_message' => 'Ciao! Vorrei ricevere informazioni sulle vostre escursioni a Zanzibar.',
        'whatsapp_floating_enabled' => '1',
        'booking_notification_emails' => '',
        'default_currency' => 'USD',
        'pdf_terms' => "La presente conferma è valida per la data e i servizi indicati.\nPer modifiche o cancellazioni contattaci il prima possibile ai recapiti riportati in questo documento.",
        'social_facebook' => '',
        'social_instagram' => '',
        'social_tiktok' => '',
        'social_youtube' => '',
        'social_tripadvisor' => '',
        'seo_default_title' => 'Escursioni a Zanzibar e safari in Tanzania con guida locale',
        'seo_default_description' => 'Escursioni a Zanzibar e safari in Tanzania organizzati da una guida locale con 12 anni di esperienza: Mnemba, Nakupenda, Prison Island, Stone Town, Safari Blue, Serengeti e Nyerere.',
        'seo_title_suffix' => ' | Sullemani Escursioni Zanzibar',
        'google_site_verification' => '',
        'ga4_measurement_id' => '',
        'default_og_image_id' => '',
        'logo_media_id' => '',
        // Maintenance mode (Admin → Maintenance & backup)
        'maintenance_enabled' => '0',
        'maintenance_message' => '',
        'maintenance_since' => '',
        'maintenance_by' => '',
        // Outgoing email (Admin → Settings → Email). The password is stored encrypted.
        'mail_enabled' => '0',
        'mail_host' => '',
        'mail_port' => '',
        'mail_encryption' => 'ssl',
        'mail_username' => '',
        'mail_password_enc' => '',
        'mail_from_address' => '',
        'mail_from_name' => '',
    ];

    protected static ?array $loaded = null;

    public static function all(): array
    {
        if (static::$loaded !== null) {
            return static::$loaded;
        }

        try {
            $stored = Cache::rememberForever(self::CACHE_KEY, function () {
                return Schema::hasTable('settings') ? Setting::pluck('value', 'key')->all() : [];
            });
        } catch (Throwable) {
            $stored = [];
        }

        return static::$loaded = array_merge(self::DEFAULTS, array_filter($stored, fn ($v) => $v !== null));
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = static::all()[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    public static function set(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => is_array($value) ? json_encode($value) : $value]);
        }

        static::flush();
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        static::$loaded = null;
    }

    public static function whatsappDigits(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) static::get('whatsapp_number', ''));

        return $digits !== '' ? $digits : null;
    }

    /**
     * Official Click to Chat link: https://wa.me/<number>?text=<urlencoded message>
     */
    public static function whatsappUrl(?string $message = null): ?string
    {
        $digits = static::whatsappDigits();

        if (! $digits) {
            return null;
        }

        $message ??= static::get('whatsapp_default_message');

        return 'https://wa.me/'.$digits.($message ? '?text='.rawurlencode($message) : '');
    }

    /**
     * Who receives "new booking" / "new inquiry" emails:
     * the addresses set by the Super Admin in Settings + every active admin who subscribed in "My profile"
     * (and has the matching permission). If nobody is set, the public company email is used.
     *
     * @param  'bookings'|'inquiries'|null  $type
     */
    public static function notificationEmails(?string $type = null): array
    {
        $list = (string) static::get('booking_notification_emails', '');
        $emails = array_filter(array_map('trim', preg_split('/[,;\s]+/', $list) ?: []), fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL));

        foreach (static::subscribedAdmins($type) as $user) {
            $emails[] = $user->notificationAddress();
        }

        if (empty($emails) && filter_var(static::get('company_email'), FILTER_VALIDATE_EMAIL)) {
            $emails = [static::get('company_email')];
        }

        return array_values(array_unique(array_map('mb_strtolower', $emails)));
    }

    /** Active admins subscribed to this type of notification (and allowed to see it). */
    public static function subscribedAdmins(?string $type = null)
    {
        try {
            $query = \App\Models\User::query()->where('is_active', true);
            $type === 'inquiries' ? $query->where('notify_inquiries', true)
                : ($type === 'bookings' ? $query->where('notify_bookings', true)
                : $query->where(fn ($q) => $q->where('notify_bookings', true)->orWhere('notify_inquiries', true)));

            return $query->get()->filter(fn ($u) => $type === null || $u->hasPermission($type))->values();
        } catch (Throwable) {
            return collect();
        }
    }

    public static function socialLinks(): array
    {
        $labels = [
            'social_facebook' => 'Facebook',
            'social_instagram' => 'Instagram',
            'social_tiktok' => 'TikTok',
            'social_youtube' => 'YouTube',
            'social_tripadvisor' => 'Tripadvisor',
        ];

        $links = [];
        foreach ($labels as $key => $label) {
            $url = static::get($key);
            if ($url && filter_var($url, FILTER_VALIDATE_URL)) {
                $links[$label] = $url;
            }
        }

        return $links;
    }
}
