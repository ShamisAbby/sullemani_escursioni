<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useTailwind();
        Paginator::defaultView('pagination.site');
        \Carbon\Carbon::setLocale(config('app.locale', 'it'));

        // Outgoing email settings saved in Admin → Settings → Email (override .env when switched on).
        // Applied only when the mailer is first used, so the decrypted password never ends up
        // in the configuration cache (php artisan config:cache).
        $this->app->resolving('mail.manager', fn () => \App\Support\MailSettings::apply());

        /* ---------- Authorization ---------- */

        Gate::before(function (User $user) {
            if (! $user->is_active) {
                return false;
            }

            return $user->isSuperAdmin() ? true : null;
        });

        // Module access, e.g. ->middleware('can:module,bookings')
        Gate::define('module', fn (User $user, string $module) => $user->hasPermission($module));

        // Reserved to the Super Admin (Gate::before already returns true for them)
        Gate::define('super-admin', fn (User $user) => false);

        /* ---------- Rate limiting for public forms ---------- */

        RateLimiter::for('public-forms', function (Request $request) {
            return [
                Limit::perMinute(5)->by('form-min:'.$request->ip()),
                Limit::perHour(30)->by('form-hour:'.$request->ip()),
            ];
        });

        RateLimiter::for('admin-login', function (Request $request) {
            return [
                Limit::perMinute(5)->by('login:'.mb_strtolower((string) $request->input('email')).'|'.$request->ip()),
                Limit::perMinute(20)->by('login-ip:'.$request->ip()),
            ];
        });

        /* ---------- Shared data for the public layout ---------- */

        View::composer(['public.*', 'errors.404'], fn ($view) => $view->with('site', Settings::all()));

        View::composer('layouts.public', function ($view) {
            static $shared = null;

            if ($shared === null) {
                $shared = ['menus' => [], 'footerPages' => collect(), 'footerCategories' => collect(), 'megaCategories' => collect()];

                try {
                    if (Schema::hasTable('menu_items')) {
                        $shared['menus'] = MenuItem::with('children')->whereNull('parent_id')->where('is_active', true)
                            ->orderBy('sort_order')->get()->groupBy('location');
                        $shared['footerPages'] = Page::published()->where('show_in_footer', true)->orderBy('sort_order')->get(['title', 'slug']);
                        $shared['footerCategories'] = Category::published()->ordered()->get(['name', 'slug']);

                        // "Escursioni" mega menu: categories with their published tours (featured first)
                        $shared['megaCategories'] = Category::published()->where('show_in_menu', true)->ordered()
                            ->with(['image', 'tours' => fn ($q) => $q->published()->with(['featuredImage', 'destination'])
                                ->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('title')])
                            ->get()
                            ->filter(fn ($c) => $c->tours->isNotEmpty())
                            ->values();
                    }
                } catch (Throwable $e) {
                    report($e);
                }
            }

            $view->with($shared)->with('site', Settings::all());
        });

        // Rebuild the sitemap whenever public content changes.
        foreach ([\App\Models\Tour::class, Page::class, Category::class, \App\Models\Destination::class] as $model) {
            $model::saved(fn () => \Illuminate\Support\Facades\Cache::forget('sitemap.xml'));
            $model::deleted(fn () => \Illuminate\Support\Facades\Cache::forget('sitemap.xml'));
        }
    }
}
