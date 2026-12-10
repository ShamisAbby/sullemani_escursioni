<?php

use App\Http\Middleware\EnsureActiveAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Models\Redirect;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SecurityHeaders::class, \App\Http\Middleware\PublicMaintenanceMode::class, \App\Http\Middleware\TrackPageView::class]);
        $middleware->alias(['admin' => EnsureActiveAdmin::class, 'permission' => \App\Http\Middleware\RequirePermission::class, 'admin.locale' => \App\Http\Middleware\SetAdminLocale::class]);
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Upload bigger than PHP's post_max_size: explain it instead of showing an error page.
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, Request $request) {
            $message = 'The upload is too large for the server (limit: '.ini_get('post_max_size').' per upload). Upload fewer or smaller images at a time.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 413);
            }

            // The session is not started yet at this point, so the message travels in the URL.
            $back = strtok((string) (url()->previous() ?: url('/admin')), '?');

            return redirect()->to($back.'?upload_too_large='.urlencode(ini_get('post_max_size')));
        });

        // Before showing a 404, look for an admin-defined redirect (e.g. after a slug change).
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->isMethod('GET')) {
                return null;
            }

            try {
                $redirect = Redirect::where('from_path', Redirect::normalisePath($request->getPathInfo()))->first();
            } catch (Throwable) {
                return null;
            }

            if ($redirect) {
                $redirect->increment('hits');

                return redirect($redirect->to_url, $redirect->status_code);
            }

            return null;
        });
    })->create();
