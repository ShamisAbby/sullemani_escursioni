<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Media;
use App\Models\Page;
use App\Models\Tour;
use App\Models\TourImage;
use App\Services\MediaService;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    public function __construct(protected MediaService $media)
    {
    }

    public function index(Request $request)
    {
        $items = Media::query()
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($q) => $q
                ->where('original_name', 'like', '%'.$request->input('q').'%')
                ->orWhere('alt', 'like', '%'.$request->input('q').'%')))
            ->when($request->boolean('senza_alt'), fn ($q) => $q->where(fn ($q) => $q->whereNull('alt')->orWhere('alt', '')))
            ->latest()->paginate(48)->withQueryString();

        return view('admin.media.index', compact('items'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:8192', 'dimensions:min_width=200,min_height=200'],
            'alt' => ['nullable', 'string', 'max:190'],
            'credit' => ['nullable', 'string', 'max:190'],
        ], [
            'files.*.mimetypes' => 'Only JPG, PNG or WebP images are accepted.',
            'files.*.max' => 'Each image can be at most 8 MB.',
        ]);

        foreach ($request->file('files') as $file) {
            $this->media->store($file, $request->input('alt'), $request->user()->id, $request->input('credit'));
        }

        ActivityLogger::log('media.uploaded', count($request->file('files')).' images uploaded');

        return back()->with('success', 'Images uploaded.');
    }

    public function update(Request $request, Media $media)
    {
        $media->update($request->validate([
            'alt' => ['nullable', 'string', 'max:190'],
            'title' => ['nullable', 'string', 'max:190'],
            'credit' => ['nullable', 'string', 'max:190'],
        ]));

        return back()->with('success', 'Image details updated.');
    }

    public function destroy(Media $media)
    {
        $inUse = Tour::withTrashed()->where('featured_image_id', $media->id)->orWhere('og_image_id', $media->id)->exists()
            || TourImage::where('media_id', $media->id)->exists()
            || Category::where('image_id', $media->id)->orWhere('og_image_id', $media->id)->exists()
            || Destination::where('image_id', $media->id)->orWhere('og_image_id', $media->id)->exists()
            || Page::where('hero_image_id', $media->id)->orWhere('og_image_id', $media->id)->orWhere('team_image_id', $media->id)->exists();

        if ($inUse) {
            return back()->with('error', 'This image is used by a tour, category, destination or page. Replace it before deleting.');
        }

        $this->media->delete($media);
        ActivityLogger::log('media.deleted', 'Image deleted: '.$media->original_name);

        return back()->with('success', 'Image deleted.');
    }

    /** JSON list used by the image picker inside forms. */
    public function picker(Request $request)
    {
        abort_unless($request->user()->hasPermission('media') || $request->user()->hasPermission('tours')
            || $request->user()->hasPermission('content') || $request->user()->hasPermission('taxonomies'), 403);

        $items = Media::query()
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($q) => $q
                ->where('original_name', 'like', '%'.$request->input('q').'%')
                ->orWhere('alt', 'like', '%'.$request->input('q').'%')))
            ->latest()->paginate(30);

        return response()->json([
            'data' => $items->map(fn (Media $m) => ['id' => $m->id, 'url' => $m->variantUrl('sm'), 'alt' => $m->alt, 'name' => $m->original_name])->all(),
            'next' => $items->nextPageUrl(),
        ]);
    }

    public function quickUpload(Request $request)
    {
        abort_unless($request->user()->hasPermission('media') || $request->user()->hasPermission('tours')
            || $request->user()->hasPermission('content') || $request->user()->hasPermission('taxonomies'), 403);

        $request->validate([
            'file' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:8192', 'dimensions:min_width=200,min_height=200'],
            'alt' => ['nullable', 'string', 'max:190'],
            'credit' => ['nullable', 'string', 'max:190'],
        ], [
            'file.mimetypes' => 'Only JPG, PNG or WebP images are accepted.',
            'file.max' => 'Each image can be at most 8 MB.',
            'file.dimensions' => 'The image is too small (minimum 200 × 200 px).',
            'file.uploaded' => 'The server refused this file because it is larger than its upload limit ('.ini_get('upload_max_filesize').').',
        ]);

        $media = $this->media->store($request->file('file'), $request->input('alt'), $request->user()->id, $request->input('credit'));

        return response()->json(['id' => $media->id, 'url' => $media->variantUrl('sm'), 'alt' => $media->alt, 'name' => $media->original_name]);
    }
}
