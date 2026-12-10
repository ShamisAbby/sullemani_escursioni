<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\HomeSection;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;

class HomeSectionController extends Controller
{
    public function index()
    {
        $sections = HomeSection::orderBy('sort_order')->get();

        return view('admin.home.index', compact('sections'));
    }

    public function edit(HomeSection $section)
    {
        $faqs = $section->key === 'faq' ? Faq::general()->orderBy('sort_order')->get() : collect();

        return view('admin.home.edit', compact('section', 'faqs'));
    }

    public function update(Request $request, HomeSection $section)
    {
        $data = $request->validate([
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'title' => ['nullable', 'string', 'max:190'],
            'subtitle' => ['nullable', 'string', 'max:1000'],
            'body' => ['nullable', 'string', 'max:5000'],
            'is_visible' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'items' => ['nullable', 'array', 'max:20'],
            'items.*.title' => ['nullable', 'string', 'max:190'],
            'items.*.text' => ['nullable', 'string', 'max:1000'],
            'items.*.icon' => ['nullable', 'string', 'max:40'],
            'items.*.url' => ['nullable', 'string', 'max:255'],
            'items.*.media_id' => ['nullable', 'integer', 'exists:media,id'],
            'slides' => ['nullable', 'array', 'max:8'],
            'slides.*.media_id' => ['nullable', 'integer', 'exists:media,id'],
            'more_image_id' => ['nullable', 'integer', 'exists:media,id'],
            'image_id' => ['nullable', 'integer', 'exists:media,id'],
            'cta_primary_label' => ['nullable', 'string', 'max:60'],
            'cta_primary_url' => ['nullable', 'string', 'max:255'],
            'cta_secondary_label' => ['nullable', 'string', 'max:60'],
            'cta_secondary_url' => ['nullable', 'string', 'max:255'],
            'faq_ids' => ['nullable', 'array'],
            'faq_ids.*' => ['integer', 'exists:faqs,id'],
        ]);

        $payload = $section->data ?? [];
        $payload['items'] = collect($data['items'] ?? [])
            ->filter(fn ($i) => filled($i['title'] ?? null) || filled($i['text'] ?? null))
            ->map(fn ($i) => array_filter([
                'title' => $i['title'] ?? null,
                'text' => $i['text'] ?? null,
                'icon' => $i['icon'] ?? null,
                'url' => $i['url'] ?? null,
                'media_id' => isset($i['media_id']) ? (int) $i['media_id'] : null,
            ], fn ($v) => $v !== null && $v !== ''))->values()->all();

        foreach (['cta_primary_label', 'cta_primary_url', 'cta_secondary_label', 'cta_secondary_url'] as $key) {
            $payload[$key] = $data[$key] ?? null;
        }
        if ($section->key === 'hero') {
            $payload['slides'] = array_values(array_filter(array_map(fn ($s) => (int) ($s['media_id'] ?? 0), $data['slides'] ?? [])));
        }
        if ($section->key === 'intro') {
            $payload['image_id'] = isset($data['image_id']) ? (int) $data['image_id'] : null;
        }
        if (in_array($section->key, ['featured_zanzibar', 'featured_safari'], true)) {
            $payload['more_image_id'] = isset($data['more_image_id']) ? (int) $data['more_image_id'] : null;
        }
        if ($section->key === 'faq') {
            $payload['faq_ids'] = array_map('intval', $data['faq_ids'] ?? []);
        }

        $section->update([
            'eyebrow' => $data['eyebrow'] ?? null,
            'title' => $data['title'] ?? null,
            'subtitle' => $data['subtitle'] ?? null,
            'body' => $data['body'] ?? null,
            'is_visible' => $request->boolean('is_visible'),
            'sort_order' => (int) ($data['sort_order'] ?? $section->sort_order),
            'data' => $payload,
        ]);

        ActivityLogger::log('home.updated', "Homepage section updated: {$section->label}", $section);

        return redirect()->route('admin.home.edit', $section)->with('success', 'Section updated.');
    }
}
