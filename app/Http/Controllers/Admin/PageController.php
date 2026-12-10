<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Redirect;
use App\Support\ActivityLogger;
use App\Support\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    /** Slugs used by fixed routes that a CMS page must not take over. */
    public const RESERVED = ['admin', 'escursioni', 'categorie', 'destinazioni', 'tour-privati', 'recensioni', 'faq',
        'contatti', 'richiedi-preventivo', 'grazie-prenotazione', 'grazie-contatto', 'prenotazione', 'sitemap', 'robots', 'storage', 'build', 'up'];

    public function index()
    {
        $pages = Page::orderBy('template')->orderBy('sort_order')->orderBy('title')->get();

        return view('admin.pages.index', compact('pages'));
    }

    public function create()
    {
        return view('admin.pages.form', ['page' => new Page(['status' => ContentStatus::Draft, 'template' => 'default'])]);
    }

    public function store(Request $request)
    {
        $page = new Page($this->validated($request));
        $page->save();
        ActivityLogger::log('page.created', "Page created: {$page->title}", $page);

        return redirect()->route('admin.pages.edit', $page)->with('success', 'Page created.');
    }

    public function edit(Page $page)
    {
        return view('admin.pages.form', ['page' => $page->load(['heroImage', 'ogImage'])]);
    }

    public function update(Request $request, Page $page)
    {
        $oldSlug = $page->slug;
        $page->update($this->validated($request, $page));

        if ($oldSlug !== $page->slug && $page->template !== 'system') {
            Redirect::updateOrCreate(['from_path' => '/'.$oldSlug], ['to_url' => '/'.$page->slug, 'status_code' => 301]);
        }

        ActivityLogger::log('page.updated', "Page updated: {$page->title}", $page);

        return redirect()->route('admin.pages.edit', $page)->with('success', 'Changes saved.');
    }

    public function destroy(Page $page)
    {
        if ($page->template === 'system') {
            return back()->with('error', 'System pages cannot be deleted: you can only edit their texts.');
        }

        $page->delete();
        ActivityLogger::log('page.deleted', "Page deleted: {$page->title}");

        return redirect()->route('admin.pages.index')->with('success', 'Page deleted.');
    }

    protected function validated(Request $request, ?Page $page = null): array
    {
        $isSystem = $page?->template === 'system';

        if ($isSystem) {
            $request->merge(['slug' => $page->slug, 'template' => 'system']);
        } else {
            $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('title', ''))]);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['required', 'alpha_dash', 'max:190', Rule::unique('pages', 'slug')->ignore($page?->id),
                $isSystem ? 'string' : Rule::notIn(self::RESERVED)],
            'template' => ['required', Rule::in($isSystem ? ['system'] : ['default', 'legal', 'about'])],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'body' => ['nullable', 'string', 'max:100000'],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'show_in_footer' => ['nullable', 'boolean'],
            'seo_title' => ['nullable', 'string', 'max:190'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'og_image_id' => ['nullable', 'integer', 'exists:media,id'],
            'hero_image_id' => ['nullable', 'integer', 'exists:media,id'],
            'team_image_id' => ['nullable', 'integer', 'exists:media,id'],
            'team_caption' => ['nullable', 'string', 'max:190'],
            'review_notes' => ['nullable', 'string', 'max:3000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], ['slug.not_in' => 'This address is reserved for a website page. Choose another one.']);

        $data['body'] = HtmlSanitizer::clean($data['body'] ?? '');
        $data['show_in_footer'] = $request->boolean('show_in_footer');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
