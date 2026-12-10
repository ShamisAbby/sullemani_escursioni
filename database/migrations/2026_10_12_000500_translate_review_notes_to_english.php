<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The team-only "notes to verify" on tours and pages were seeded in Italian.
 * Replace them with the English version, but only where the note is still exactly
 * the original text (notes edited by the team are left untouched).
 */
return new class extends Migration
{
    public function up(): void
    {
        $rows = require database_path('data/review_notes_en.php');
        $rows[] = ['pages', 'tour-privati',
            'Indicare nei singoli tour (spunta «Disponibile come tour privato») quali escursioni sono effettivamente disponibili in forma privata: il PDF non lo specifica.',
            'Mark on each tour (tick «Available as a private tour») which excursions are really available privately: the PDF does not say.'];

        $normalise = fn (?string $text) => trim(str_replace("\r\n", "\n", (string) $text));

        foreach ($rows as [$table, $slug, $italian, $english]) {
            $current = DB::table($table)->where('slug', $slug)->value('review_notes');

            // Saving a form turns line breaks into \r\n, so compare normalised text
            if ($current !== null && $normalise($current) === $normalise($italian)) {
                DB::table($table)->where('slug', $slug)->update(['review_notes' => $english]);
            }
        }
    }

    public function down(): void
    {
        //
    }
};
