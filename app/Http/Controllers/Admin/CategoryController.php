<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Redirect;
use App\Support\ActivityLogger;
use App\Support\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        $items = Category::withCount('tours')->ordered()->get();

        return view('admin.categories.index', compact('items'));
    }

    public function create()
    {
        return view('admin.categories.form', ['item' => new Category(['is_published' => true])]);
    }

    public function store(Request $request)
    {
        $item = Category::create($this->validated($request));
        ActivityLogger::log('category.created', "Category created: {$item->name}", $item);

        return redirect()->route('admin.categories.edit', $item)->with('success', 'Category created.');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', ['item' => $category->load(['image', 'ogImage'])]);
    }

    public function update(Request $request, Category $category)
    {
        $oldSlug = $category->slug;
        $category->update($this->validated($request, $category));

        if ($oldSlug !== $category->slug) {
            $prefix = '/'.Str::before(trim(parse_url(route('categories.show', $category), PHP_URL_PATH), '/'), '/');
            Redirect::updateOrCreate(['from_path' => $prefix.'/'.$oldSlug], ['to_url' => $prefix.'/'.$category->slug, 'status_code' => 301]);
        }

        ActivityLogger::log('category.updated', "Category updated: {$category->name}", $category);

        return redirect()->route('admin.categories.edit', $category)->with('success', 'Changes saved.');
    }

    public function destroy(Category $category)
    {
        $name = $category->name;
        $category->delete();
        ActivityLogger::log('category.deleted', "Category deleted: {$name}");

        return redirect()->route('admin.categories.index')->with('success', "\"{$name}\" deleted. Linked tours were not deleted.");
    }

    protected function validated(Request $request, ?Category $item = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name', ''))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'slug' => ['required', 'alpha_dash', 'max:190', Rule::unique('categories', 'slug')->ignore($item?->id)],
            'summary' => ['nullable', 'string', 'max:600'],
            'description' => ['nullable', 'string', 'max:20000'],
            'image_id' => ['nullable', 'integer', 'exists:media,id'],
            'og_image_id' => ['nullable', 'integer', 'exists:media,id'],
            'is_published' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'seo_title' => ['nullable', 'string', 'max:190'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'show_in_menu' => ['nullable', 'boolean'],
        ]);

        $data['description'] = HtmlSanitizer::clean($data['description'] ?? '');
        $data['is_published'] = $request->boolean('is_published');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['show_in_menu'] = $request->boolean('show_in_menu');

        return $data;
    }
}
