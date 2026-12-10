<?php

namespace App\Support\Geo;

use Throwable;

/**
 * Turns an IP address into an approximate location (country, city, coordinates)
 * using a local copy of the free DB-IP "IP to City Lite" database.
 *
 * The IP address is only used for this lookup and is never stored.
 * Without the database file every lookup simply returns null.
 */
class GeoIp
{
    private static ?MmdbReader $reader = null;

    private static ?string $readerPath = null;

    public static function path(): string
    {
        return (string) config('services.geoip.path', storage_path('app/geoip/dbip-city-lite.mmdb'));
    }

    public static function available(): bool
    {
        return is_file(static::path());
    }

    /** @return array{country: string, city: ?string, latitude: ?float, longitude: ?float}|null */
    public static function lookup(?string $ip): ?array
    {
        if (! $ip || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) || ! static::available()) {
            return null;
        }

        try {
            if (static::$reader === null || static::$readerPath !== static::path()) {
                static::$reader = new MmdbReader(static::path());
                static::$readerPath = static::path();
            }
            $record = static::$reader->get($ip);
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        $country = strtoupper((string) ($record['country']['iso_code'] ?? ''));
        if (! preg_match('/^[A-Z]{2}$/', $country)) {
            return null;
        }

        $city = $record['city']['names']['en'] ?? null;
        $lat = $record['location']['latitude'] ?? null;
        $lon = $record['location']['longitude'] ?? null;

        return [
            'country' => $country,
            'city' => is_string($city) && $city !== '' ? mb_substr($city, 0, 80) : null,
            'latitude' => is_numeric($lat) ? round((float) $lat, 4) : null,
            'longitude' => is_numeric($lon) ? round((float) $lon, 4) : null,
        ];
    }

    /** English country name for an ISO code (e.g. "TZ" → "Tanzania"). */
    public static function countryName(string $code): string
    {
        $code = strtoupper($code);
        if (class_exists(\Locale::class)) {
            $name = \Locale::getDisplayRegion('-'.$code, 'en');
            if ($name && $name !== $code && $name !== 'Unknown Region') {
                return $name;
            }
        }

        return $code;
    }

    /** Forget the open database (used after downloading a new copy). */
    public static function reset(): void
    {
        static::$reader = null;
        static::$readerPath = null;
    }
}
