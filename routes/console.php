<?php

use Illuminate\Support\Facades\Schedule;

/*
| Production: add ONE cron entry on the server (see README):
|   * * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
*/

// Process queued emails on hosting without a permanent queue worker
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')->everyMinute()->withoutOverlapping();

// Retry emails that failed (e.g. temporary SMTP problems)
Schedule::command('emails:retry-failed')->everyFifteenMinutes()->withoutOverlapping();

Schedule::command('queue:prune-failed --hours=720')->daily();

// Delete website statistics older than the retention period (see App\Models\PageView)
Schedule::command('model:prune', ['--model' => [\App\Models\PageView::class]])->daily();

// Visitor-location database (DB-IP City Lite, published monthly)
Schedule::command('geoip:update')->monthlyOn(6, '03:20')->withoutOverlapping();
