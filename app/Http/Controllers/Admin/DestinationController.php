<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\Redirect;
use App\Support\ActivityLogger;
use App\Support\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DestinationController extends Controller
{
    public function index()
    {
        $items = Destination::withCount('tours')->ordered()->get();

        return view('admin.destinations.index', compact('items'));
    }

    public function create()
    {
        return view('admin.destinations.form', ['item' => new Destination(['is_published' => true])]);
    }

    public function store(Request $request)
    {
        $item = Destination::create($this->validated($request));
        ActivityLogger::log('destination.created', "Destination created: {$item->name}", $item);

        return redirect()->route('admin.destinations.edit', $item)->with('success', 'Destination created.');
    }

    public function edit(Destination $destination)
    {
        return view('admin.destinations.form', ['item' => $destination->load(['image', 'ogImage'])]);
    }

    public function update(Request $request, Destination $destination)
    {
        $oldSlug = $destination->slug;
        $destination->update($this->validated($request, $destination));

        if ($oldSlug !== $destination->slug) {
            $prefix = '/'.Str::before(trim(parse_url(route('destinations.show', $destination), PHP_URL_PATH), '/'), '/');
            Redirect::updateOrCreate(['from_path' => $prefix.'/'.$oldSlug], ['to_url' => $prefix.'/'.$destination->slug, 'status_code' => 301]);
        }

        ActivityLogger::log('destination.updated', "Destination updated: {$destination->name}", $destination);

        return redirect()->route('admin.destinations.edit', $destination)->with('success', 'Changes saved.');
    }

    public function destroy(Destination $destination)
    {
        $name = $destination->name;
        $destination->delete();
        ActivityLogger::log('destination.deleted', "Destination deleted: {$name}");

        return redirect()->route('admin.destinations.index')->with('success', "\"{$name}\" deleted. Linked tours were not deleted.");
    }

    protected function validated(Request $request, ?Destination $item = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name', ''))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'slug' => ['required', 'alpha_dash', 'max:190', Rule::unique('destinations', 'slug')->ignore($item?->id)],
            'summary' => ['nullable', 'string', 'max:600'],
            'description' => ['nullable', 'string', 'max:20000'],
            'image_id' => ['nullable', 'integer', 'exists:media,id'],
            'og_image_id' => ['nullable', 'integer', 'exists:media,id'],
            'is_published' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'seo_title' => ['nullable', 'string', 'max:190'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'region' => ['required', Rule::in(array_keys(Destination::REGIONS))],
        ]);

        $data['description'] = HtmlSanitizer::clean($data['description'] ?? '');
        $data['is_published'] = $request->boolean('is_published');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        

        return $data;
    }
}
