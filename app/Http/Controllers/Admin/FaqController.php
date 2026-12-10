<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** General FAQs shown on the /faq page (tour FAQs are edited inside each tour). */
class FaqController extends Controller
{
    public function index()
    {
        $faqs = Faq::general()->orderBy('sort_order')->get();

        return view('admin.faqs.index', compact('faqs'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'faqs' => ['nullable', 'array', 'max:100'],
            'faqs.*.group' => ['nullable', 'string', 'max:80'],
            'faqs.*.question' => ['nullable', 'string', 'max:255'],
            'faqs.*.answer' => ['nullable', 'string', 'max:3000'],
            'faqs.*.is_published' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($data) {
            Faq::general()->delete();
            foreach (array_values($data['faqs'] ?? []) as $i => $item) {
                if (blank($item['question'] ?? null) || blank($item['answer'] ?? null)) {
                    continue;
                }
                Faq::create([
                    'tour_id' => null,
                    'group' => $item['group'] ?? null,
                    'question' => $item['question'],
                    'answer' => $item['answer'],
                    'is_published' => (bool) ($item['is_published'] ?? false),
                    'sort_order' => $i,
                ]);
            }
        });

        ActivityLogger::log('faq.updated', 'General FAQs updated');

        return back()->with('success', 'FAQs saved.');
    }
}
