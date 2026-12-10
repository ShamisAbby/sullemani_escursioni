<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use App\Support\ActivityLogger;
use App\Support\CacheManager;
use App\Support\Settings;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MaintenanceController extends Controller
{
    public function index()
    {
        $info = [
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'env' => app()->environment(),
            'debug' => config('app.debug'),
            'db' => DB::connection()->getDriverName(),
            'queue' => config('queue.default'),
            'mail' => config('mail.default'),
            'storage_link' => is_link(public_path('storage')) || is_dir(public_path('storage')),
            'failed_emails' => EmailLog::where('status', 'failed')->count(),
            'pending_jobs' => DB::getSchemaBuilder()->hasTable('jobs') ? DB::table('jobs')->count() : 0,
        ];

        $maintenance = [
            'enabled' => Settings::get('maintenance_enabled') === '1',
            'message' => Settings::get('maintenance_message', ''),
            'since' => Settings::get('maintenance_since') ? \Illuminate\Support\Carbon::parse(Settings::get('maintenance_since')) : null,
            'by' => Settings::get('maintenance_by'),
        ];

        $caches = CacheManager::status();
        $cacheTypes = CacheManager::TYPES;

        return view('admin.maintenance', compact('info', 'maintenance', 'caches', 'cacheTypes'));
    }

    public function clearCache(Request $request)
    {
        $type = $request->validate(['type' => ['nullable', 'in:all,'.implode(',', array_keys(CacheManager::TYPES))]])['type'] ?? 'all';
        $results = CacheManager::clear($type);

        $labels = collect($results)->map(fn ($r, $k) => CacheManager::TYPES[$k][0].': '.$r['message'])->values()->all();
        ActivityLogger::log('maintenance.cache', $type === 'all' ? 'All caches cleared' : 'Cache cleared: '.CacheManager::TYPES[$type][0], null, ['results' => $labels]);

        $failed = collect($results)->contains(fn ($r) => ! $r['ok']);
        $response = back()->with($failed ? 'error' : 'success', ($type === 'all' ? 'Caches cleared.' : CacheManager::TYPES[$type][0].' cleared.'))
            ->with('cache_results', $results);

        // Also ask the LiteSpeed web server (Hostinger) to drop any cached pages
        return $type === 'all' ? $response->header('X-LiteSpeed-Purge', '*') : $response;
    }

    /** Turn the public maintenance page on or off (the admin area always stays available). */
    public function toggle(Request $request)
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'maintenance_message' => ['nullable', 'string', 'max:500'],
        ]);

        $enable = (bool) $data['enabled'];
        $wasEnabled = Settings::get('maintenance_enabled') === '1';

        Settings::set(array_filter([
            'maintenance_enabled' => $enable ? '1' : '0',
            'maintenance_message' => $request->has('maintenance_message') ? trim((string) $data['maintenance_message']) : null,
            'maintenance_since' => $enable && ! $wasEnabled ? now()->toIso8601String() : ($enable ? null : ''),
            'maintenance_by' => $enable && ! $wasEnabled ? $request->user()->name : ($enable ? null : ''),
        ], fn ($v) => $v !== null));

        if ($enable !== $wasEnabled) {
            ActivityLogger::log('maintenance.mode', $enable ? 'Maintenance mode turned on' : 'Maintenance mode turned off');
        }

        return back()->with('success', match (true) {
            $enable && ! $wasEnabled => 'Maintenance mode is ON: visitors now see the maintenance page. You can still browse the site while logged in.',
            ! $enable && $wasEnabled => 'Maintenance mode is OFF: the website is open to everyone again.',
            default => 'Maintenance message saved.',
        });
    }

    /** Shows the maintenance page exactly as visitors will see it. */
    public function preview()
    {
        return response()->view('errors.maintenance', ['message' => Settings::get('maintenance_message'), 'preview' => true])
            ->header('X-Robots-Tag', 'noindex');
    }
}
