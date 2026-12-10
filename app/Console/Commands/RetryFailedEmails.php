<?php

namespace App\Console\Commands;

use App\Models\EmailLog;
use App\Services\EmailService;
use Illuminate\Console\Command;

class RetryFailedEmails extends Command
{
    protected $signature = 'emails:retry-failed {--max-attempts=5}';

    protected $description = 'Retries failed emails (also used by the scheduler).';

    public function handle(EmailService $emails): int
    {
        $logs = EmailLog::where('status', 'failed')
            ->where('attempts', '<', (int) $this->option('max-attempts'))
            ->where('updated_at', '<=', now()->subMinutes(10))
            ->get();

        foreach ($logs as $log) {
            $emails->retry($log);
        }

        $this->info($logs->count().' emails queued for retry.');

        return self::SUCCESS;
    }
}
