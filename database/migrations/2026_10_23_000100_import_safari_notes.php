<?php

use App\Models\Tour;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Adds the safari programmes from info/New Note 1-3.pdf to an existing website.
 *
 * - Notes 2 and 3 are new packages: created by content:import-tours (existing tours are never touched).
 * - Note 1 is the detailed programme of the existing 5-day safari (PDF n. 15). Its fields are updated
 *   ONLY where they still contain the original imported text, so changes made in the admin are kept.
 *   The day-by-day itinerary is added only if the tour has none.
 *
 * On a fresh install (no tours yet) nothing happens here: the normal seeder imports everything.
 */
return new class extends Migration
{
    private const SLUG = 'safari-serengeti-ngorongoro-tarangire-5-giorni';

    public function up(): void
    {
        if (Tour::withTrashed()->count() === 0) {
            return;
        }

        Artisan::call('content:import-tours');

        $tour = Tour::where('slug', self::SLUG)->first();
        if (! $tour) {
            return;
        }

        $notes = require database_path('seeders/data/safari_notes.php');
        $new = $notes[self::SLUG];
        $old = $this->original();
        $kept = [];

        DB::transaction(function () use ($tour, $new, $old, &$kept) {
            $norm = fn ($v) => trim(preg_replace('/\s+/u', ' ', html_entity_decode(preg_replace('/<[^>]+>/', ' ', (string) $v), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            $same = fn ($a, $b) => $norm($a) === $norm($b);

            foreach (['tagline', 'summary'] as $field) {
                $same($tour->{$field}, $old[$field]) ? $tour->{$field} = $new[$field] : $kept[] = $field;
            }
            $same($tour->overview, $old['overview']) ? $tour->overview = HtmlSanitizer::clean($new['overview']) : $kept[] = 'overview';
            ($tour->highlights ?? []) === $old['highlights'] ? $tour->highlights = $new['highlights'] : $kept[] = 'highlights';
            ($tour->activities ?? []) === $old['activities'] ? $tour->activities = $new['activities'] : $kept[] = 'activities';
            if (empty($tour->important_info)) {
                $tour->important_info = $new['important_info'];
            }
            foreach (['departure_info', 'return_info'] as $field) {
                if (blank($tour->{$field})) {
                    $tour->{$field} = $new[$field];
                }
            }
            if (! str_contains((string) $tour->source_ref, 'Note')) {
                $tour->source_ref = $new['source_ref'];
            }

            // Day-by-day programme: only if none has been entered yet
            if (! $tour->itinerary()->exists()) {
                foreach ($new['itinerary'] as $i => $step) {
                    $tour->itinerary()->create([
                        'day_number' => $step['day'], 'title' => $step['title'], 'description' => $step['description'],
                        'location' => $step['location'] ?? null, 'sort_order' => $i,
                    ]);
                }
            } else {
                $kept[] = 'itinerary';
            }

            // Included services: replace only if still exactly the imported list
            $currentIncluded = $tour->inclusions()->where('type', 'included')->orderBy('sort_order')->pluck('text')->all();
            if ($currentIncluded === $old['included']) {
                $tour->inclusions()->where('type', 'included')->delete();
                foreach ($new['included'] as $i => [$text, $review]) {
                    $tour->inclusions()->create(['type' => 'included', 'text' => $text, 'needs_review' => $review, 'sort_order' => $i]);
                }
                $offset = count($new['included']);
                foreach ($tour->inclusions()->where('type', 'excluded')->orderBy('sort_order')->get() as $j => $exc) {
                    $exc->update(['sort_order' => $offset + $j]);
                }
            } else {
                $kept[] = 'included services';
            }

            // FAQs: replace only if still exactly the imported ones
            $currentFaqs = $tour->faqs()->orderBy('sort_order')->get()->map(fn ($f) => [$f->question, $f->answer])->all();
            if ($currentFaqs === $old['faqs']) {
                $tour->faqs()->delete();
                foreach ($new['faqs'] as $i => [$q, $a]) {
                    $tour->faqs()->create(['question' => $q, 'answer' => $a, 'is_published' => true, 'sort_order' => $i]);
                }
            } else {
                $kept[] = 'FAQs';
            }

            $note = $new['review_notes'];
            if ($kept) {
                $note .= 'Not overwritten because they had been edited in the admin (compare with info/New Note 1.pdf): '.implode(', ', $kept).".\n";
            }
            $tour->review_notes = $same($tour->review_notes, $old['review_notes'])
                ? rtrim($note)
                : trim($note."\n".$tour->review_notes);

            $tour->save();
        });

        Cache::forget('sitemap.xml');
    }

    public function down(): void
    {
        // Content import: nothing to roll back automatically (edit or delete the tours in the admin).
    }

    /** Values originally imported for PDF n. 15 (before New Note 1). */
    private function original(): array
    {
        $common = "Price not given in the PDF: enter it, or leave it empty to show «Prezzo su richiesta» (price on request).\n"
            ."Times, meeting point / pick-up and duration are not given in the PDF.\n"
            ."Services marked «to confirm» (hidden on the website) must be checked: untick them once confirmed.";

        return [
            'tagline' => 'Il grande safari del nord della Tanzania',
            'summary' => 'Il safari più completo nel nord della Tanzania: Tarangire, l\'Area di Conservazione di Ngorongoro e il Serengeti, con numerosi game drive e quattro notti di pernottamento.',
            'overview' => '<p>Un itinerario completo per chi sogna di esplorare tre delle destinazioni più iconiche della Tanzania: il Parco Nazionale del <strong>Tarangire</strong>, l\'Area di Conservazione di <strong>Ngorongoro</strong> e il Parco Nazionale del <strong>Serengeti</strong>.</p>'
                .'<p>Cinque giorni attraverso alcuni degli ecosistemi più spettacolari dell\'Africa orientale, con diverse giornate dedicate all\'osservazione degli animali e all\'esplorazione. Quattro notti di pernottamento sono incluse.</p>',
            'highlights' => ['Parco Nazionale del Tarangire', 'Area di Conservazione di Ngorongoro', 'Parco Nazionale del Serengeti', 'Numerosi game drive', 'Quattro notti di pernottamento'],
            'activities' => ['Safari', 'Game drive in 4x4', 'Osservazione della fauna'],
            'included' => ['4 notti di pernottamento', 'Trasporto per il safari', 'Fuoristrada 4x4', 'Guida professionale', 'Pasti', 'Tasse di ingresso ai parchi e all\'area di conservazione'],
            'faqs' => [
                ['Il pernottamento è incluso?', 'Sì, sono incluse quattro notti di pernottamento.'],
                ['Qual è il programma giorno per giorno?', 'Il safari tocca Tarangire, Ngorongoro e Serengeti. Il programma dettagliato giorno per giorno ti viene inviato insieme alla proposta.'],
            ],
            'review_notes' => "Day-by-day programme not given in the PDF (add it to the itinerary if available).\nType of accommodation not given.\n".$common,
        ];
    }
};
