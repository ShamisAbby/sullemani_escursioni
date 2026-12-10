<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin area is in English; the public website stays in Italian (APP_LOCALE=it).
 * Validation messages, dates ("2 minutes ago", month names) and pagination follow this locale.
 */
class SetAdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $previous = app()->getLocale();

        app()->setLocale('en');
        Carbon::setLocale('en');

        try {
            return $next($request);
        } finally {
            // Never leak the admin locale into anything that runs afterwards (queued jobs, tests, Octane…)
            app()->setLocale($previous);
            Carbon::setLocale($previous);
        }
    }
}
