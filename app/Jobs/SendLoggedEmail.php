<?php

namespace App\Jobs;

use App\Models\EmailLog;
use App\Services\EmailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class SendLoggedEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(public int $emailLogId)
    {
    }

    public function handle(EmailService $emails): void
    {
        $log = EmailLog::with(['booking', 'inquiry'])->find($this->emailLogId);

        if (! $log || $log->status === 'sent') {
            return;
        }

        $log->increment('attempts');

        try {
            $mailable = $emails->build($log->type, $log->booking, $log->inquiry, $log->payload ?? []);
            // Staff notifications are in English, everything the traveller receives is in Italian.
            $locale = in_array($log->type, ['booking_admin', 'inquiry_admin'], true) ? 'en' : 'it';
            Mail::to($log->recipient)->locale($locale)->send($mailable);

            $log->update(['status' => 'sent', 'error' => null, 'sent_at' => now()]);

            if ($log->type === 'booking_confirmed' && $log->booking) {
                $log->booking->forceFill(['confirmation_sent_at' => now()])->saveQuietly();
            }
        } catch (Throwable $e) {
            report($e);
            $log->update(['status' => 'failed', 'error' => Str::limit($e->getMessage(), 1000)]);

            // On a real queue, let the worker retry automatically; on "sync" never break the web request.
            if (config('queue.default') !== 'sync' && $this->attempts() < $this->tries) {
                $this->release($this->backoff[$this->attempts() - 1] ?? 300);
            }
        }
    }
}
