<?php

use App\Models\Tour;
use App\Models\TourOption;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Adds the safari packages and prices from info/Safaris.pdf to an existing website.
 *
 * - New packages are created by content:import-tours (existing tours are never touched by it).
 * - Prices are added to existing packages ONLY where no price has been entered yet,
 *   so anything typed in the admin is kept. What was skipped is written in the tour's review notes.
 *
 * On a fresh install (no tours yet) nothing happens here: the normal seeder imports everything.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Tour::withTrashed()->count() === 0) {
            return;
        }

        Artisan::call('content:import-tours');

        $data = require database_path('seeders/data/safaris_pdf.php');

        foreach ($data['prices'] as $slug => $p) {
            $tour = Tour::with('options')->where('slug', $slug)->first();
            if (! $tour) {
                continue;
            }

            DB::transaction(function () use ($tour, $p) {
                $kept = [];
                $hadAnyPrice = $tour->price !== null || ! empty($tour->group_prices)
                    || $tour->options->contains(fn ($o) => $o->price !== null || ! empty($o->group_prices));

                if (isset($p['group_prices'])) {
                    if (! $hadAnyPrice) {
                        $tour->group_prices = $p['group_prices'];
                    } else {
                        $kept[] = 'group prices (a price was already entered)';
                    }
                }

                if (isset($p['duration_label']) && $tour->duration_label === $p['duration_label']['from']) {
                    $tour->duration_label = $p['duration_label']['to'];
                }

                if (isset($p['options'])) {
                    if ($tour->options->isEmpty()) {
                        foreach ($p['options'] as $i => $o) {
                            $tour->options()->create([
                                'name' => $o['name'], 'description' => $o['description'] ?? null,
                                'price_basis' => 'per_person', 'group_prices' => $o['group_prices'],
                                'is_default' => $o['is_default'] ?? false, 'is_active' => true, 'sort_order' => $i,
                            ]);
                        }
                    } else {
                        $kept[] = 'options (the tour already has options)';
                    }
                }

                foreach ($p['option_prices'] ?? [] as $name => [$price, $newName]) {
                    /** @var TourOption|null $option */
                    $option = $tour->options->firstWhere('name', $name);
                    if (! $option) {
                        $kept[] = "price for option «{$name}» (option renamed or removed)";
                    } elseif ($option->price !== null || ! empty($option->group_prices)) {
                        $kept[] = "price for option «{$name}» (a price was already entered)";
                    } else {
                        $option->update(['price' => $price, 'price_basis' => 'per_person', 'name' => $newName ?? $option->name]);
                    }
                }

                // The PDF prices are in euro: switch the currency only if no price existed before
                if (! $hadAnyPrice) {
                    $tour->currency = 'EUR';
                    $tour->price_basis = 'per_person';
                }

                $note = 'Prices from info/Safaris.pdf ('.$p['pdf'].'). '.($p['note'] ?? '');
                if ($kept) {
                    $note .= "\nNot changed because they had been edited in the admin – compare with info/Safaris.pdf: ".implode('; ', $kept).'.';
                }
                $tour->review_notes = trim($note."\n".$tour->review_notes);
                $tour->save();
            });
        }

        Cache::forget('sitemap.xml');
    }

    public function down(): void
    {
        // Content import: nothing to roll back automatically (edit or delete the tours in the admin).
    }
};
