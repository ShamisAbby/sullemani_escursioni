<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Enums\PriceBasis;
use App\Http\Controllers\Controller;
use App\Http\Controllers\TourController as PublicTourController;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Tour;
use App\Services\TourService;
use App\Support\ActivityLogger;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TourController extends Controller
{
    public function __construct(protected TourService $service)
    {
    }

    public function index(Request $request)
    {
        $tours = Tour::with(['category', 'destination', 'featuredImage'])
            ->withCount(['bookings', 'inclusions as review_items_count' => fn ($q) => $q->where('needs_review', true)])
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->input('q').'%'))
            ->when($request->filled('stato'), fn ($q) => $q->where('status', $request->input('stato')))
            ->when($request->filled('categoria'), fn ($q) => $q->where('category_id', $request->integer('categoria')))
            ->when($request->boolean('da_verificare'), fn ($q) => $q->whereNotNull('review_notes')->where('review_notes', '!=', ''))
            ->ordered()->paginate(25)->withQueryString();

        $categories = Category::ordered()->get();

        return view('admin.tours.index', compact('tours', 'categories'));
    }

    public function create()
    {
        $tour = new Tour(['status' => ContentStatus::Draft, 'currency' => \App\Support\Settings::get('default_currency', 'USD')]);

        return view('admin.tours.form', $this->formData($tour));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $tour = $this->service->save(new Tour, $data, $request->user()->id);
        ActivityLogger::log('tour.created', "Tour created: {$tour->title}", $tour);

        return redirect()->route('admin.tours.edit', $tour)->with('success', 'Tour created.');
    }

    public function edit(Tour $tour)
    {
        $tour->load(['options', 'itinerary', 'inclusions', 'faqs', 'images.media', 'categories', 'destinations', 'related', 'featuredImage', 'ogImage']);

        return view('admin.tours.form', $this->formData($tour));
    }

    public function update(Request $request, Tour $tour)
    {
        $data = $this->validated($request, $tour);
        $this->service->save($tour, $data, $request->user()->id);
        ActivityLogger::log('tour.updated', "Tour updated: {$tour->title}", $tour);

        return redirect()->route('admin.tours.edit', $tour)->with('success', 'Changes saved.');
    }

    public function destroy(Tour $tour)
    {
        $title = $tour->title;
        $tour->delete(); // soft delete: bookings keep their reference
        ActivityLogger::log('tour.deleted', "Tour deleted: {$title}", $tour);

        return redirect()->route('admin.tours.index')->with('success', "The tour \"{$title}\" was deleted.");
    }

    public function duplicate(Request $request, Tour $tour)
    {
        $copy = $this->service->duplicate($tour, $request->user()->id);
        ActivityLogger::log('tour.duplicated', "Tour duplicated: {$tour->title}", $copy);

        return redirect()->route('admin.tours.edit', $copy)->with('success', 'Copy created as a draft.');
    }

    public function status(Request $request, Tour $tour)
    {
        $data = $request->validate(['status' => ['required', Rule::enum(ContentStatus::class)]]);
        $tour->status = ContentStatus::from($data['status']);
        if ($tour->status === ContentStatus::Published && ! $tour->published_at) {
            $tour->published_at = now();
        }
        $tour->save();
        ActivityLogger::log('tour.status', "Tour status \"{$tour->title}\": {$tour->status->label()}", $tour);

        return back()->with('success', 'Status updated: '.$tour->status->label().'.');
    }

    public function preview(Tour $tour)
    {
        return app(PublicTourController::class)->render($tour, preview: true);
    }

    protected function formData(Tour $tour): array
    {
        return [
            'tour' => $tour,
            'categories' => Category::ordered()->get(),
            'destinations' => Destination::ordered()->get(),
            'allTours' => Tour::where('id', '!=', $tour->id ?? 0)->ordered()->get(['id', 'title']),
            'statuses' => ContentStatus::options(),
            'priceBases' => PriceBasis::options(),
            'currencies' => Money::CURRENCIES,
        ];
    }

    protected function validated(Request $request, ?Tour $tour = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('title', ''))]);

        return $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['required', 'string', 'max:190', 'alpha_dash', Rule::unique('tours', 'slug')->ignore($tour?->id)],
            'source_ref' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', 'exists:categories,id'],
            'destination_id' => ['nullable', 'integer', 'exists:destinations,id'],
            'destinations' => ['nullable', 'array'],
            'destinations.*' => ['integer', 'exists:destinations,id'],
            'related' => ['nullable', 'array'],
            'related.*' => ['integer', 'exists:tours,id'],
            'tagline' => ['nullable', 'string', 'max:190'],
            'summary' => ['nullable', 'string', 'max:600'],
            'overview' => ['nullable', 'string', 'max:20000'],
            'featured_image_id' => ['nullable', 'integer', 'exists:media,id'],
            'og_image_id' => ['nullable', 'integer', 'exists:media,id'],
            'duration_unit' => ['nullable', Rule::in(['hours', 'days'])],
            'duration_value' => ['nullable', 'numeric', 'min:0', 'max:60'],
            'duration_label' => ['nullable', 'string', 'max:190'],
            'departure_info' => ['nullable', 'string', 'max:2000'],
            'return_info' => ['nullable', 'string', 'max:2000'],
            'meeting_point' => ['nullable', 'string', 'max:2000'],
            'availability_info' => ['nullable', 'string', 'max:2000'],
            'activities' => ['nullable', 'string', 'max:5000'],
            'highlights' => ['nullable', 'string', 'max:5000'],
            'what_to_bring' => ['nullable', 'string', 'max:5000'],
            'important_info' => ['nullable', 'string', 'max:5000'],
            'price' => ['nullable', 'numeric', 'gt:0', 'max:1000000'],
            'currency' => ['required', Rule::in(array_keys(Money::CURRENCIES))],
            'price_basis' => ['nullable', Rule::enum(PriceBasis::class)],
            'child_price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'child_price_note' => ['nullable', 'string', 'max:190'],
            'price_note' => ['nullable', 'string', 'max:190'],
            'group_prices' => ['nullable', 'string', 'max:2000', $this->groupPricesRule()],
            'min_participants' => ['nullable', 'integer', 'min:1', 'max:500'],
            'max_participants' => ['nullable', 'integer', 'min:1', 'max:500', 'gte:min_participants'],
            'is_featured' => ['nullable', 'boolean'],
            'is_private_available' => ['nullable', 'boolean'],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'seo_title' => ['nullable', 'string', 'max:190'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'seo_keywords' => ['nullable', 'string', 'max:2000'],
            'review_notes' => ['nullable', 'string', 'max:5000'],

            'options' => ['nullable', 'array', 'max:20'],
            'options.*.id' => ['nullable', 'integer'],
            'options.*.name' => ['nullable', 'string', 'max:190'],
            'options.*.description' => ['nullable', 'string', 'max:2000'],
            'options.*.duration_label' => ['nullable', 'string', 'max:190'],
            'options.*.price' => ['nullable', 'numeric', 'gt:0', 'max:1000000'],
            'options.*.price_basis' => ['nullable', Rule::enum(PriceBasis::class)],
            'options.*.child_price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'options.*.group_prices' => ['nullable', 'string', 'max:2000', $this->groupPricesRule()],
            'options.*.min_participants' => ['nullable', 'integer', 'min:1', 'max:500'],
            'options.*.max_participants' => ['nullable', 'integer', 'min:1', 'max:500'],
            'options.*.included' => ['nullable', 'string', 'max:3000'],
            'options.*.availability_info' => ['nullable', 'string', 'max:1000'],
            'options.*.is_default' => ['nullable', 'boolean'],
            'options.*.is_active' => ['nullable', 'boolean'],

            'itinerary' => ['nullable', 'array', 'max:60'],
            'itinerary.*.day_number' => ['nullable', 'integer', 'min:1', 'max:60'],
            'itinerary.*.time_label' => ['nullable', 'string', 'max:50'],
            'itinerary.*.title' => ['nullable', 'string', 'max:190'],
            'itinerary.*.description' => ['nullable', 'string', 'max:3000'],
            'itinerary.*.location' => ['nullable', 'string', 'max:190'],
            'itinerary.*.duration_label' => ['nullable', 'string', 'max:80'],

            'inclusions' => ['nullable', 'array', 'max:80'],
            'inclusions.*.type' => ['nullable', Rule::in(['included', 'excluded'])],
            'inclusions.*.text' => ['nullable', 'string', 'max:255'],
            'inclusions.*.needs_review' => ['nullable', 'boolean'],

            'faqs' => ['nullable', 'array', 'max:40'],
            'faqs.*.question' => ['nullable', 'string', 'max:255'],
            'faqs.*.answer' => ['nullable', 'string', 'max:3000'],
            'faqs.*.is_published' => ['nullable', 'boolean'],

            'gallery' => ['nullable', 'array', 'max:40'],
            'gallery.*.media_id' => ['nullable', 'integer', 'exists:media,id'],
            'gallery.*.alt' => ['nullable', 'string', 'max:190'],
        ], [], [
            'title' => 'title',
            'summary' => 'short description',
            'price' => 'price',
            'max_participants' => 'maximum participants',
        ]);
    }

    /** Each line must read "<people> = <total price>", e.g. "2 = 2250". */
    protected function groupPricesRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            [, $invalid] = \App\Support\GroupPrices::parse((string) $value);
            if ($invalid) {
                $fail('Price by group size: write one line per group, like «2 = 2250». Not understood: «'.\Illuminate\Support\Str::limit($invalid[0], 40).'».');
            }
        };
    }
}
