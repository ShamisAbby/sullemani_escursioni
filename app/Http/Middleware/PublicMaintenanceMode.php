<?php

namespace App\Http\Middleware;

use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Maintenance mode switched on/off from Admin → Maintenance & backup.
 *
 * Visitors get a "503 Service Unavailable" page (the correct signal for search engines),
 * while the admin area keeps working and logged-in staff can still browse the website.
 */
class PublicMaintenanceMode
{
    private const ALWAYS_OPEN = ['admin', 'admin/*', 'up', 'robots.txt'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! self::enabled() || $request->is(...self::ALWAYS_OPEN) || $request->user()?->is_active) {
            return $next($request);
        }

        $retryAfter = 1800;

        return response()->view('errors.maintenance', ['message' => Settings::get('maintenance_message')], 503)
            ->header('Retry-After', (string) $retryAfter)
            ->header('Cache-Control', 'no-store')
            ->header('X-Robots-Tag', 'noindex');
    }

    public static function enabled(): bool
    {
        return Settings::get('maintenance_enabled') === '1';
    }
}
