<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InquiryController extends Controller
{
    public function index(Request $request)
    {
        $inquiries = Inquiry::with('tour')
            ->when($request->filled('stato'), fn ($q) => $q->where('status', $request->input('stato')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->input('q').'%';
                $q->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term)->orWhere('message', 'like', $term));
            })
            ->latest()->paginate(25)->withQueryString();

        $counts = Inquiry::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.inquiries.index', compact('inquiries', 'counts'));
    }

    public function show(Inquiry $inquiry)
    {
        // First time someone opens a new inquiry: mark it as opened (and remember who/when)
        if ($inquiry->status === InquiryStatus::New) {
            $inquiry->status = InquiryStatus::Opened;
            $inquiry->opened_at ??= now();
            $inquiry->opened_by ??= auth()->id();
            $inquiry->save();

            ActivityLogger::log('inquiry.opened', "Inquiry from {$inquiry->name} opened", $inquiry);
        }

        $inquiry->load(['tour', 'handler', 'opener', 'emailLogs']);

        return view('admin.inquiries.show', compact('inquiry'));
    }

    public function update(Request $request, Inquiry $inquiry)
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(InquiryStatus::class)],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $inquiry->status = InquiryStatus::from($data['status']);
        $inquiry->internal_notes = $data['internal_notes'] ?? null;
        $inquiry->handled_by = $request->user()->id;
        $inquiry->save();

        ActivityLogger::log('inquiry.updated', "Inquiry from {$inquiry->name}: {$inquiry->status->label()}", $inquiry);

        return back()->with('success', 'Inquiry updated.');
    }
}
