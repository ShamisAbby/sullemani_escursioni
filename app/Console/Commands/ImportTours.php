<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Destination;
use App\Models\Tour;
use App\Services\TourService;
use App\Support\Settings;
use App\Support\TextList;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Repeatable import of the initial tour packages (database/seeders/data/tours.php).
 * By default existing tours are left untouched, so edits made in the admin are never lost.
 */
class ImportTours extends Command
{
    protected $signature = 'content:import-tours
                            {--update : Also overwrite existing tours with the data from the file}
                            {--draft : Import new tours as drafts instead of published}';

    protected $description = 'Imports the initial tour packages (from the PDF) without creating duplicates.';

    public function handle(TourService $service): int
    {
        $taxonomies = require database_path('seeders/data/taxonomies.php');
        $tours = require database_path('seeders/data/tours.php');
        $update = (bool) $this->option('update');

        DB::transaction(function () use ($taxonomies, $tours, $service, $update) {
            foreach ($taxonomies['categories'] as $data) {
                $this->upsert(Category::class, $data, $update);
            }
            foreach ($taxonomies['destinations'] as $data) {
                $this->upsert(Destination::class, $data, $update);
            }

            $categories = Category::pluck('id', 'slug');
            $destinations = Destination::pluck('id', 'slug');
            $created = $updated = $skipped = 0;

            foreach ($tours as $i => $t) {
                $existing = Tour::withTrashed()->where('slug', $t['slug'])->first();

                if ($existing && ! $update) {
                    $skipped++;

                    continue;
                }

                $payload = [
                    'title' => $t['title'],
                    'slug' => $t['slug'],
                    'source_ref' => $t['source_ref'] ?? null,
                    'tagline' => $t['tagline'] ?? null,
                    'summary' => $t['summary'] ?? null,
                    'overview' => $t['overview'] ?? null,
                    'category_id' => $categories[$t['category']] ?? null,
                    'categories' => array_values(array_filter(array_map(fn ($s) => $categories[$s] ?? null, $t['categories'] ?? []))),
                    'destination_id' => isset($t['destination']) ? ($destinations[$t['destination']] ?? null) : null,
                    'destinations' => array_values(array_filter(array_map(fn ($s) => $destinations[$s] ?? null, $t['destinations'] ?? []))),
                    'duration_unit' => $t['duration_unit'] ?? null,
                    'duration_value' => $t['duration_value'] ?? null,
                    'duration_label' => $t['duration_label'] ?? null,
                    'departure_info' => $t['departure_info'] ?? null,
                    'return_info' => $t['return_info'] ?? null,
                    'highlights' => TextList::toText($t['highlights'] ?? []),
                    'activities' => TextList::toText($t['activities'] ?? []),
                    'what_to_bring' => TextList::toText($t['what_to_bring'] ?? []),
                    'important_info' => TextList::toText($t['important_info'] ?? []),
                    // Prices only when the source document gives them (never invented)
                    'price' => $t['price'] ?? null,
                    'currency' => $t['currency'] ?? $existing->currency ?? Settings::get('default_currency', 'USD'),
                    'price_basis' => $t['price_basis'] ?? null,
                    'group_prices' => \App\Support\GroupPrices::toText($t['group_prices'] ?? []),
                    'is_featured' => $t['featured'] ?? false,
                    'is_private_available' => false,
                    'status' => $existing?->status?->value ?? ($this->option('draft') ? 'draft' : 'published'),
                    'sort_order' => ($i + 1) * 10,
                    'seo_title' => $t['seo_title'] ?? null,
                    'seo_description' => $t['seo_description'] ?? null,
                    'seo_keywords' => $t['seo_keywords'] ?? null,
                    'review_notes' => $t['review_notes'] ?? null,
                    'itinerary' => array_map(fn ($s) => [
                        'day_number' => $s['day'] ?? null,
                        'title' => $s['title'],
                        'description' => $s['description'] ?? null,
                        'location' => $s['location'] ?? null,
                    ], $t['itinerary'] ?? []),
                    'inclusions' => array_merge(
                        array_map(fn ($inc) => ['type' => 'included', 'text' => $inc[0], 'needs_review' => $inc[1]], $t['included'] ?? []),
                        array_map(fn ($exc) => ['type' => 'excluded', 'text' => $exc, 'needs_review' => false], $t['excluded'] ?? []),
                    ),
                    'faqs' => array_map(fn ($f) => ['question' => $f[0], 'answer' => $f[1], 'is_published' => true], $t['faqs'] ?? []),
                    'options' => array_map(fn ($o) => [
                        'name' => $o['name'],
                        'description' => $o['description'] ?? null,
                        'duration_label' => $o['duration_label'] ?? null,
                        'price' => $o['price'] ?? null,
                        'price_basis' => $o['price_basis'] ?? null,
                        'group_prices' => \App\Support\GroupPrices::toText($o['group_prices'] ?? []),
                        'included' => TextList::toText($o['included'] ?? []),
                        'is_default' => $o['is_default'] ?? false,
                        'is_active' => true,
                    ], $t['options'] ?? []),
                    // Keep photos already attached in the admin
                    'featured_image_id' => $existing?->featured_image_id,
                    'gallery' => $existing ? $existing->images->map(fn ($img) => ['media_id' => $img->media_id, 'alt' => $img->alt])->all() : [],
                    'related' => [],
                ];

                if ($existing?->trashed()) {
                    $existing->restore();
                }

                $service->save($existing ?? new Tour, $payload);
                $existing ? $updated++ : $created++;
            }

            // Second pass: related tours (all slugs now exist)
            foreach ($tours as $t) {
                $tour = Tour::where('slug', $t['slug'])->first();
                if ($tour && (! $tour->related()->exists() || $update)) {
                    $tour->related()->sync(Tour::whereIn('slug', $t['related'] ?? [])->pluck('id'));
                }
            }

            $this->info("Tours created: {$created} · updated: {$updated} · already present and left unchanged: {$skipped}");
        });

        return self::SUCCESS;
    }

    protected function upsert(string $model, array $data, bool $update): void
    {
        $record = $model::where('slug', $data['slug'])->first();

        if (! $record) {
            $model::create($data + ['is_published' => true]);
        } elseif ($update) {
            $record->update($data);
        }
    }
}
