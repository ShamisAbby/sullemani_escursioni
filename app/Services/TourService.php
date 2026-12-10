<?php

namespace App\Services;

use App\Enums\ContentStatus;
use App\Models\Tour;
use App\Models\TourOption;
use App\Support\HtmlSanitizer;
use App\Support\TextList;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Saves a tour together with all of its nested content in one transaction.
 */
class TourService
{
    public function save(Tour $tour, array $data, ?int $userId = null): Tour
    {
        return DB::transaction(function () use ($tour, $data, $userId) {
            $attributes = Arr::only($data, [
                'title', 'slug', 'source_ref', 'category_id', 'destination_id', 'tagline', 'summary',
                'featured_image_id', 'og_image_id', 'duration_unit', 'duration_value', 'duration_label',
                'departure_info', 'return_info', 'meeting_point', 'availability_info',
                'price', 'currency', 'price_basis', 'child_price', 'child_price_note', 'price_note',
                'min_participants', 'max_participants', 'status', 'sort_order',
                'seo_title', 'seo_description', 'seo_keywords', 'review_notes',
            ]);

            $attributes['overview'] = HtmlSanitizer::clean($data['overview'] ?? '');
            $attributes['group_prices'] = \App\Support\GroupPrices::parse($data['group_prices'] ?? '')[0] ?: null;
            $attributes['slug'] = Str::slug($data['slug'] ?? '') ?: Str::slug($data['title']);
            foreach (['activities', 'highlights', 'what_to_bring', 'important_info'] as $list) {
                $attributes[$list] = TextList::fromText($data[$list] ?? '');
            }
            $attributes['is_featured'] = (bool) ($data['is_featured'] ?? false);
            $attributes['is_private_available'] = (bool) ($data['is_private_available'] ?? false);
            $attributes['updated_by'] = $userId;

            if (($attributes['status'] ?? null) === ContentStatus::Published->value && ! $tour->published_at) {
                $attributes['published_at'] = now();
            }

            $tour->fill($attributes)->save();

            // The pivot tables always contain the primary category/destination too,
            // so listings and counters can rely on a single relationship.
            $tour->categories()->sync(array_values(array_unique(array_filter([(int) $tour->category_id, ...array_map('intval', $data['categories'] ?? [])]))));
            $tour->destinations()->sync(array_values(array_unique(array_filter([(int) $tour->destination_id, ...array_map('intval', $data['destinations'] ?? [])]))));
            $tour->related()->sync(array_values(array_diff(array_map('intval', $data['related'] ?? []), [$tour->id])));

            $this->syncOptions($tour, $data['options'] ?? []);

            $tour->itinerary()->delete();
            foreach (array_values($data['itinerary'] ?? []) as $i => $item) {
                if (blank($item['title'] ?? null)) {
                    continue;
                }
                $tour->itinerary()->create([
                    'day_number' => $item['day_number'] ?? null ?: null,
                    'time_label' => $item['time_label'] ?? null,
                    'title' => $item['title'],
                    'description' => $item['description'] ?? null,
                    'location' => $item['location'] ?? null,
                    'duration_label' => $item['duration_label'] ?? null,
                    'sort_order' => $i,
                ]);
            }

            $tour->inclusions()->delete();
            foreach (array_values($data['inclusions'] ?? []) as $i => $item) {
                if (blank($item['text'] ?? null)) {
                    continue;
                }
                $tour->inclusions()->create([
                    'type' => ($item['type'] ?? 'included') === 'excluded' ? 'excluded' : 'included',
                    'text' => $item['text'],
                    'needs_review' => (bool) ($item['needs_review'] ?? false),
                    'sort_order' => $i,
                ]);
            }

            $tour->faqs()->delete();
            foreach (array_values($data['faqs'] ?? []) as $i => $item) {
                if (blank($item['question'] ?? null) || blank($item['answer'] ?? null)) {
                    continue;
                }
                $tour->faqs()->create([
                    'question' => $item['question'],
                    'answer' => $item['answer'],
                    'is_published' => (bool) ($item['is_published'] ?? false),
                    'sort_order' => $i,
                ]);
            }

            $tour->images()->delete();
            foreach (array_values($data['gallery'] ?? []) as $i => $item) {
                if (empty($item['media_id'])) {
                    continue;
                }
                $tour->images()->create(['media_id' => (int) $item['media_id'], 'alt' => $item['alt'] ?? null, 'sort_order' => $i]);
            }

            return $tour->fresh();
        });
    }

    protected function syncOptions(Tour $tour, array $options): void
    {
        $keep = [];
        $hasDefault = false;

        foreach (array_values($options) as $i => $item) {
            if (blank($item['name'] ?? null)) {
                continue;
            }

            $option = ! empty($item['id']) ? $tour->options()->whereKey($item['id'])->first() : null;
            $option ??= new TourOption(['tour_id' => $tour->id]);

            $isDefault = (bool) ($item['is_default'] ?? false) && ! $hasDefault;
            $hasDefault = $hasDefault || $isDefault;

            $option->fill([
                'tour_id' => $tour->id,
                'name' => $item['name'],
                'description' => $item['description'] ?? null,
                'duration_label' => $item['duration_label'] ?? null,
                'price' => ($item['price'] ?? '') !== '' ? $item['price'] : null,
                'price_basis' => ($item['price_basis'] ?? '') !== '' ? $item['price_basis'] : null,
                'child_price' => ($item['child_price'] ?? '') !== '' ? $item['child_price'] : null,
                'group_prices' => \App\Support\GroupPrices::parse($item['group_prices'] ?? '')[0] ?: null,
                'min_participants' => ($item['min_participants'] ?? '') !== '' ? $item['min_participants'] : null,
                'max_participants' => ($item['max_participants'] ?? '') !== '' ? $item['max_participants'] : null,
                'included' => TextList::fromText($item['included'] ?? ''),
                'availability_info' => $item['availability_info'] ?? null,
                'is_default' => $isDefault,
                'is_active' => (bool) ($item['is_active'] ?? false),
                'sort_order' => $i,
            ])->save();

            $keep[] = $option->id;
        }

        // Removed options: bookings keep their own snapshot of the option name.
        $tour->options()->whereNotIn('id', $keep ?: [0])->delete();
    }

    public function duplicate(Tour $tour, ?int $userId = null): Tour
    {
        return DB::transaction(function () use ($tour, $userId) {
            $tour->load(['options', 'itinerary', 'inclusions', 'faqs', 'images', 'categories', 'destinations', 'related']);

            $copy = $tour->replicate(['published_at']);
            $copy->title = $tour->title.' (copia)';
            $base = $tour->slug.'-copia';
            $slug = $base;
            $n = 2;
            while (Tour::withTrashed()->where('slug', $slug)->exists()) {
                $slug = $base.'-'.$n++;
            }
            $copy->slug = $slug;
            $copy->status = ContentStatus::Draft;
            $copy->is_featured = false;
            $copy->updated_by = $userId;
            $copy->save();

            foreach (['options', 'itinerary', 'inclusions', 'faqs', 'images'] as $relation) {
                foreach ($tour->{$relation} as $child) {
                    $new = $child->replicate();
                    $new->tour_id = $copy->id;
                    $new->save();
                }
            }

            $copy->categories()->sync($tour->categories->pluck('id'));
            $copy->destinations()->sync($tour->destinations->pluck('id'));
            $copy->related()->sync($tour->related->pluck('id'));

            return $copy;
        });
    }
}
