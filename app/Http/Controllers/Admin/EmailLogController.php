<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use App\Services\EmailService;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;

class EmailLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = EmailLog::with(['booking', 'inquiry'])
            ->when($request->filled('stato'), fn ($q) => $q->where('status', $request->input('stato')))
            ->latest()->paginate(30)->withQueryString();

        return view('admin.emails.index', compact('logs'));
    }

    public function retry(EmailLog $emailLog, EmailService $emails)
    {
        if ($emailLog->status === 'sent') {
            return back()->with('error', 'This email has already been sent.');
        }

        // Inquiry emails are only retried by users who may see inquiries
        if ($emailLog->inquiry_id && ! auth()->user()->hasPermission('inquiries')) {
            abort(403);
        }

        $log = $emails->retry($emailLog);
        ActivityLogger::log('email.retry', "Retried sending to {$emailLog->recipient}", $emailLog);

        return back()->with($log->status === 'sent' ? 'success' : ($log->status === 'failed' ? 'error' : 'success'), match ($log->status) {
            'sent' => 'Email sent.',
            'failed' => 'Sending failed: '.$log->error,
            default => 'Email queued again.',
        });
    }
}
