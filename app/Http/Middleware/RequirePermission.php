<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Server-side module authorisation for the admin, e.g. ->middleware('permission:bookings').
 * The Super Admin passes every check; inactive accounts never do.
 */
class RequirePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        abort_unless($request->user()?->hasPermission($permission), 403, 'You do not have permission to access this section.');

        return $next($request);
    }
}
