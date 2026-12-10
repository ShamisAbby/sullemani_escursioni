<?php

namespace App\Http\Controllers;

use App\Enums\PriceBasis;
use App\Support\GroupPrices;
use App\Models\Category;
use App\Models\Destination;
use App\Models\Page;
use App\Models\Tour;
use App\Support\Seo;
use App\Support\Settings;
use Illuminate\Http\Request;

class TourController extends Controller
{
    public const CARD_RELATIONS = ['featuredImage', 'images.media', 'category', 'destination', 'options'];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'categoria' => ['nullable', 'string', 'max:120'],
            'destinazione' => ['nullable', 'string', 'max:120'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $tours = Tour::published()->with(self::CARD_RELATIONS)
            ->when($filters['categoria'] ?? null, fn ($q, $slug) => $q->where(fn ($q) => $q
                ->whereHas('category', fn ($c) => $c->where('slug', $slug))
                ->orWhereHas('categories', fn ($c) => $c->where('slug', $slug))))
            ->when($filters['destinazione'] ?? null, fn ($q, $slug) => $q->where(fn ($q) => $q
                ->whereHas('destination', fn ($d) => $d->where('slug', $slug))
                ->orWhereHas('destinations', fn ($d) => $d->where('slug', $slug))))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('title', 'like', '%'.$term.'%')->orWhere('summary', 'like', '%'.$term.'%')))
            ->ordered()->paginate(12)->withQueryString();

        $categories = Category::published()->ordered()->get();
        $destinations = Destination::published()->ordered()->get();
        $intro = Page::where('slug', 'escursioni')->first();

        $hasFilters = array_filter($filters) !== [];
        $seo = Seo::make($intro?->seo_title ?: 'Tutte le escursioni a Zanzibar e i safari in Tanzania', $intro?->seo_description ?: 'Scopri tutte le escursioni a Zanzibar e i safari in Tanzania: mare, isole, Stone Town, foreste, villaggi e parchi nazionali, con guida locale.')
            ->canonical(route('tours.index'))
            ->breadcrumbs([['Escursioni', route('tours.index')]]);

        if ($hasFilters || $tours->currentPage() > 1) {
            $seo->robots = 'noindex,follow';
        }

        return view('public.tours.index', compact('tours', 'categories', 'destinations', 'filters', 'intro', 'seo'));
    }

    public function show(Tour $tour)
    {
        abort_unless($tour->isPublished(), 404);

        return $this->render($tour);
    }

    /** Shared with the admin preview (drafts included). */
    public function render(Tour $tour, bool $preview = false)
    {
        $tour->load([
            'featuredImage', 'ogImage', 'images.media', 'category', 'destination', 'destinations', 'categories',
            'activeOptions', 'itinerary', 'inclusions',
            'faqs' => fn ($q) => $q->where('is_published', true),
            'approvedReviews',
        ]);

        $related = $tour->related()->published()->with(self::CARD_RELATIONS)->take(3)->get();
        if ($related->count() < 3) {
            $related = $related->merge(
                Tour::published()->with(self::CARD_RELATIONS)
                    ->whereKeyNot($tour->id)->whereNotIn('id', $related->pluck('id'))
                    ->where(fn ($q) => $q->where('category_id', $tour->category_id)->orWhere('destination_id', $tour->destination_id))
                    ->ordered()->take(3 - $related->count())->get()
            );
        }

        $reviewCount = $tour->approvedReviews->count();
        $avgRating = $reviewCount ? round($tour->approvedReviews->avg('rating'), 1) : null;

        $options = $tour->activeOptions->map(fn ($o) => [
            // Group-size prices: the option's own table, or the tour's when the option has no price of its own
            'groups' => $groups = GroupPrices::table(! empty($o->group_prices) ? $o->group_prices : ($o->price === null ? $tour->group_prices : [])),
            'id' => $o->id,
            'name' => $o->name,
            'description' => $o->description,
            'duration' => $o->duration_label,
            'price' => $groups ? GroupPrices::lowestPerPerson($groups) : ($o->price !== null ? (float) $o->price : ($tour->price !== null ? (float) $tour->price : null)),
            'child_price' => $o->child_price !== null ? (float) $o->child_price : ($tour->child_price !== null ? (float) $tour->child_price : null),
            'basis' => ($o->price_basis ?? $tour->price_basis)?->value,
            'basis_label' => ($o->price_basis ?? $tour->price_basis ?? PriceBasis::PerPerson)->label(),
            'min' => $o->min_participants ?? $tour->min_participants,
            'max' => $o->max_participants ?? $tour->max_participants,
            'is_default' => $o->is_default,
            'included' => array_values($o->included ?? []),
        ])->values();

        $seo = Seo::make($tour->seo_title ?: $tour->title, $tour->seo_description ?: $tour->summary)
            ->canonical(route('tours.show', $tour))
            ->image($tour->ogImage ?? $tour->cardImage())
            ->type('product');

        $crumbs = [['Escursioni', route('tours.index')]];
        if ($tour->category && $tour->category->is_published) {
            $crumbs[] = [$tour->category->name, route('categories.show', $tour->category)];
        }
        $crumbs[] = [$tour->title, route('tours.show', $tour)];
        $seo->breadcrumbs($crumbs);
        $seo->schema($this->tourSchema($tour, $avgRating, $reviewCount));

        if ($preview) {
            $seo->noindex();
        }

        return view('public.tours.show', compact('tour', 'related', 'options', 'avgRating', 'reviewCount', 'seo', 'preview'));
    }

    public function private()
    {
        $page = Page::where('slug', 'tour-privati')->first();
        $tours = Tour::published()->where('is_private_available', true)->with(self::CARD_RELATIONS)->ordered()->get();

        $seo = Seo::make($page?->seo_title ?: 'Tour privati a Zanzibar e in Tanzania', $page?->seo_description ?: 'Escursioni private e itinerari su misura a Zanzibar e in Tanzania, organizzati da una guida locale.')
            ->canonical(route('tours.private'))
            ->breadcrumbs([['Tour privati', route('tours.private')]]);

        return view('public.tours.private', compact('page', 'tours', 'seo'));
    }

    protected function tourSchema(Tour $tour, ?float $avgRating, int $reviewCount): array
    {
        $image = $tour->cardImage();

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'TouristTrip',
            'name' => $tour->title,
            'description' => $tour->summary,
            'url' => route('tours.show', $tour),
            'inLanguage' => 'it-IT',
            'provider' => ['@type' => 'TravelAgency', 'name' => Settings::get('company_name'), 'url' => route('home')],
        ];

        if ($image) {
            $schema['image'] = [$image->url()];
        }

        if ($tour->itinerary->isNotEmpty()) {
            $schema['itinerary'] = [
                '@type' => 'ItemList',
                'itemListElement' => $tour->itinerary->values()->map(fn ($item, $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'item' => ['@type' => 'TouristAttraction', 'name' => $item->location ?: $item->title],
                ])->all(),
            ];
        }

        // Offers only when a verified price exists
        $price = $tour->startingPrice();
        if ($price !== null) {
            $schema['offers'] = [
                '@type' => 'Offer',
                'price' => number_format($price, 2, '.', ''),
                'priceCurrency' => $tour->currency,
                'availability' => 'https://schema.org/InStock',
                'url' => route('tours.show', $tour),
            ];
        }

        // Ratings only from real, approved reviews
        if ($avgRating !== null && $reviewCount > 0) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => $avgRating,
                'reviewCount' => $reviewCount,
                'bestRating' => 5,
                'worstRating' => 1,
            ];
        }

        // Product markup is only valid with real offers or ratings, so it is added only then.
        if (isset($schema['offers']) || isset($schema['aggregateRating'])) {
            $schema['@type'] = ['TouristTrip', 'Product'];
            $schema['brand'] = ['@type' => 'Brand', 'name' => Settings::get('company_name')];
        }

        return $schema;
    }
}
