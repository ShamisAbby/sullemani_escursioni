<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Enums\PriceBasis;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tour extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title', 'slug', 'source_ref', 'category_id', 'destination_id', 'tagline', 'summary', 'overview',
        'featured_image_id', 'og_image_id', 'duration_unit', 'duration_value', 'duration_label',
        'departure_info', 'return_info', 'meeting_point', 'availability_info',
        'activities', 'highlights', 'what_to_bring', 'important_info',
        'price', 'currency', 'price_basis', 'child_price', 'child_price_note', 'price_note', 'group_prices',
        'min_participants', 'max_participants', 'is_featured', 'is_private_available',
        'status', 'sort_order', 'seo_title', 'seo_description', 'seo_keywords', 'review_notes',
        'published_at', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'activities' => 'array',
            'highlights' => 'array',
            'what_to_bring' => 'array',
            'important_info' => 'array',
            'price' => 'decimal:2',
            'group_prices' => 'array',
            'child_price' => 'decimal:2',
            'duration_value' => 'decimal:1',
            'is_featured' => 'boolean',
            'is_private_available' => 'boolean',
            'status' => ContentStatus::class,
            'price_basis' => PriceBasis::class,
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected static function booted(): void
    {
        // Keep old links working when the slug of a published tour changes.
        static::updated(function (Tour $tour) {
            if ($tour->wasChanged('slug') && $tour->getOriginal('slug')) {
                $from = '/escursioni/'.$tour->getOriginal('slug');
                $to = '/escursioni/'.$tour->slug;
                Redirect::where('to_url', $from)->update(['to_url' => $to]);
                Redirect::where('from_path', $to)->delete();
                Redirect::updateOrCreate(['from_path' => $from], ['to_url' => $to, 'status_code' => 301]);
            }
        });
    }

    /* ---------- Relationships ---------- */

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    public function destinations(): BelongsToMany
    {
        return $this->belongsToMany(Destination::class);
    }

    public function featuredImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'featured_image_id');
    }

    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_image_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(TourImage::class)->orderBy('sort_order');
    }

    public function options(): HasMany
    {
        return $this->hasMany(TourOption::class)->orderBy('sort_order');
    }

    public function activeOptions(): HasMany
    {
        return $this->options()->where('is_active', true);
    }

    public function itinerary(): HasMany
    {
        return $this->hasMany(ItineraryItem::class)->orderBy('sort_order');
    }

    public function inclusions(): HasMany
    {
        return $this->hasMany(TourInclusion::class)->orderBy('sort_order');
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class)->orderBy('sort_order');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->where('status', 'approved')->latest();
    }

    public function related(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'tour_related', 'tour_id', 'related_tour_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /* ---------- Scopes ---------- */

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', ContentStatus::Published->value);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('sort_order')->orderBy('title');
    }

    /* ---------- Helpers ---------- */

    public function isPublished(): bool
    {
        return $this->status === ContentStatus::Published;
    }

    public function publicIncluded()
    {
        return $this->inclusions->where('type', 'included')->where('needs_review', false)->values();
    }

    public function publicExcluded()
    {
        return $this->inclusions->where('type', 'excluded')->where('needs_review', false)->values();
    }

    public function pendingReviewCount(): int
    {
        return $this->inclusions->where('needs_review', true)->count();
    }

    /**
     * The lowest verified price across the tour and its active options (for "da ..." labels).
     */
    public function startingPrice(): ?float
    {
        $activeOptions = $this->relationLoaded('options') ? $this->options->where('is_active', true) : collect();
        $prices = collect([$this->price, \App\Support\GroupPrices::lowestPerPerson($this->group_prices)])
            ->merge($activeOptions->pluck('price'))
            ->merge($activeOptions->map(fn ($o) => \App\Support\GroupPrices::lowestPerPerson($o->group_prices)))
            ->filter(fn ($p) => $p !== null && (float) $p > 0)
            ->map(fn ($p) => (float) $p);

        return $prices->isEmpty() ? null : $prices->min();
    }

    public function priceLabel(): string
    {
        $price = $this->startingPrice();

        if ($price === null) {
            return 'Prezzo su richiesta';
        }

        $hasMultiple = ($this->relationLoaded('options') && $this->options->where('is_active', true)->whereNotNull('price')->count() > 1)
            || ! empty($this->group_prices)
            || ($this->relationLoaded('options') && $this->options->where('is_active', true)->contains(fn ($o) => ! empty($o->group_prices)));

        return ($hasMultiple ? 'da ' : '').Money::format($price, $this->currency);
    }

    public function durationText(): ?string
    {
        if ($this->duration_label) {
            return $this->duration_label;
        }

        if ($this->duration_value) {
            $v = rtrim(rtrim((string) $this->duration_value, '0'), '.');

            return $this->duration_unit === 'days'
                ? $v.' '.((float) $v === 1.0 ? 'giorno' : 'giorni')
                : $v.' '.((float) $v === 1.0 ? 'ora' : 'ore');
        }

        return null;
    }

    public function cardImage(): ?Media
    {
        return $this->featuredImage ?? $this->images->first()?->media;
    }

    public function url(): string
    {
        return route('tours.show', $this);
    }
}
