<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\Tour;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SeoController extends Controller
{
    /** Overview of metadata quality + redirect management. */
    public function index()
    {
        $tours = Tour::published()->ordered()->get(['id', 'title', 'slug', 'seo_title', 'seo_description', 'summary', 'featured_image_id']);
        $pages = Page::published()->get(['id', 'title', 'slug', 'seo_title', 'seo_description', 'template']);
        $categories = Category::published()->get(['id', 'name', 'slug', 'seo_title', 'seo_description']);
        $destinations = Destination::published()->get(['id', 'name', 'slug', 'seo_title', 'seo_description']);
        $redirects = Redirect::orderBy('from_path')->get();

        $titles = $tours->map(fn ($t) => mb_strtolower($t->seo_title ?: $t->title))
            ->merge($pages->map(fn ($p) => mb_strtolower($p->seo_title ?: $p->title)))
            ->countBy()->filter(fn ($c) => $c > 1)->keys()->all();

        return view('admin.seo.index', compact('tours', 'pages', 'categories', 'destinations', 'redirects', 'titles'));
    }

    public function storeRedirect(Request $request)
    {
        $request->merge(['from_path' => Redirect::normalisePath((string) $request->input('from_path'))]);

        $data = $request->validate([
            'from_path' => ['required', 'string', 'max:255', 'unique:redirects,from_path', Rule::notIn(['/', '/admin'])],
            'to_url' => ['required', 'string', 'max:255', 'regex:#^(/|https?://)#i'],
            'status_code' => ['required', Rule::in([301, 302])],
        ]);

        $redirect = Redirect::create($data);
        ActivityLogger::log('redirect.created', "Redirect {$redirect->from_path} → {$redirect->to_url}", $redirect);

        return back()->with('success', 'Redirect created.');
    }

    public function destroyRedirect(Redirect $redirect)
    {
        $redirect->delete();
        ActivityLogger::log('redirect.deleted', "Redirect deleted: {$redirect->from_path}");

        return back()->with('success', 'Redirect deleted.');
    }
}
