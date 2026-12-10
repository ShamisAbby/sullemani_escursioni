<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Clears (and where useful rebuilds) the website's caches from Admin → Maintenance & backup.
 */
class CacheManager
{
    public const TYPES = [
        'data' => ['Website data', 'Settings, menus and other saved data. Clear it if a change made in the admin does not appear on the website.'],
        'views' => ['Page templates', 'The compiled page designs. They are rebuilt straight away.'],
        'config' => ['Configuration & routes', 'Server settings and website addresses. Rebuilt straight away for speed.'],
        'opcache' => ['PHP code cache (server)', 'The server\'s memory copy of the program code. Clear it after an update if old behaviour remains.'],
    ];

    /** @return array<string, array{ok: bool, message: string}> */
    public static function clear(string $type): array
    {
        $types = $type === 'all' ? array_keys(self::TYPES) : [$type];
        $results = [];

        foreach ($types as $t) {
            try {
                $results[$t] = match ($t) {
                    'data' => static::clearData(),
                    'views' => static::clearViews(),
                    'config' => static::clearConfig(),
                    'opcache' => static::clearOpcache(),
                };
            } catch (Throwable $e) {
                report($e);
                $results[$t] = ['ok' => false, 'message' => 'Failed: '.mb_substr($e->getMessage(), 0, 160)];
            }
        }

        return $results;
    }

    protected static function clearData(): array
    {
        Cache::flush();
        Settings::flush();

        return ['ok' => true, 'message' => 'Cleared.'];
    }

    protected static function clearViews(): array
    {
        Artisan::call('view:clear');
        if (app()->isProduction()) {
            Artisan::call('view:cache');

            return ['ok' => true, 'message' => 'Cleared and rebuilt.'];
        }

        return ['ok' => true, 'message' => 'Cleared.'];
    }

    protected static function clearConfig(): array
    {
        Artisan::call('config:clear');
        Artisan::call('route:clear');
        Artisan::call('event:clear');

        if (! app()->isProduction()) {
            return ['ok' => true, 'message' => 'Cleared.'];
        }

        try {
            Artisan::call('config:cache');
            Artisan::call('route:cache');
            Artisan::call('event:cache');
        } catch (Throwable $e) {
            // If rebuilding fails the site keeps working without these caches (just a little slower)
            Artisan::call('config:clear');
            Artisan::call('route:clear');
            report($e);

            return ['ok' => true, 'message' => 'Cleared (could not be rebuilt – the website still works normally).'];
        }

        return ['ok' => true, 'message' => 'Cleared and rebuilt.'];
    }

    protected static function clearOpcache(): array
    {
        if (! function_exists('opcache_reset') || ! static::opcacheEnabled()) {
            return ['ok' => true, 'message' => 'Not in use on this server – nothing to clear.'];
        }

        return opcache_reset()
            ? ['ok' => true, 'message' => 'Cleared.']
            : ['ok' => false, 'message' => 'The server did not allow it (restricted by the hosting).'];
    }

    protected static function opcacheEnabled(): bool
    {
        return function_exists('opcache_get_status') && (bool) @opcache_get_status(false);
    }

    /** Short description of each cache's current state, for the admin page. */
    public static function status(): array
    {
        $views = File::glob(storage_path('framework/views/*.php')) ?: [];
        $opcache = static::opcacheEnabled() ? @opcache_get_status(false) : null;

        return [
            'data' => 'Store: '.config('cache.default'),
            'views' => count($views).' compiled '.(count($views) === 1 ? 'template' : 'templates'),
            'config' => app()->configurationIsCached() ? 'Optimized (cached)' : 'Not cached',
            'opcache' => $opcache
                ? 'On · '.number_format($opcache['opcache_statistics']['num_cached_scripts'] ?? 0).' scripts · '.round(($opcache['memory_usage']['used_memory'] ?? 0) / 1048576).' MB'
                : 'Not in use',
        ];
    }
}
