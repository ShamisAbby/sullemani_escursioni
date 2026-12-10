<?php

namespace Tests\Feature;

use App\Models\Tour;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The New Note 1-3 safari programmes reach existing websites without overwriting admin edits. */
class SafariNotesImportTest extends TestCase
{
    use RefreshDatabase;

    private const SLUG = 'safari-serengeti-ngorongoro-tarangire-5-giorni';

    /** Recreate the state of a website installed before the notes existed. */
    private function oldInstall(?string $editedOverview = null): Tour
    {
        $this->artisan('content:import-tours')->assertSuccessful();
        Tour::whereIn('slug', ['safari-tanzania-6-giorni', 'safari-ngorongoro-tarangire-2-giorni'])->get()->each->forceDelete();

        $migration = require database_path('migrations/2026_10_23_000100_import_safari_notes.php');
        $old = (fn () => $this->original())->call($migration);

        $tour = Tour::where('slug', self::SLUG)->firstOrFail();
        $tour->update([
            'tagline' => $old['tagline'], 'summary' => $old['summary'],
            'overview' => $editedOverview ?? HtmlSanitizer::clean(str_replace('</p><p>', "</p>\n<p>", $old['overview'])),
            'highlights' => $old['highlights'], 'activities' => $old['activities'], 'important_info' => [],
            'departure_info' => null, 'return_info' => null, 'source_ref' => 'PDF n. 15', 'review_notes' => $old['review_notes'],
        ]);
        $tour->itinerary()->delete();
        $tour->inclusions()->delete();
        foreach ($old['included'] as $i => $text) {
            $tour->inclusions()->create(['type' => 'included', 'text' => $text, 'needs_review' => true, 'sort_order' => $i]);
        }
        $tour->inclusions()->create(['type' => 'excluded', 'text' => 'Spese personali', 'needs_review' => false, 'sort_order' => 10]);
        $tour->faqs()->delete();
        foreach ($old['faqs'] as $i => [$q, $a]) {
            $tour->faqs()->create(['question' => $q, 'answer' => $a, 'is_published' => true, 'sort_order' => $i]);
        }

        return $tour;
    }

    private function runMigration(): void
    {
        (require database_path('migrations/2026_10_23_000100_import_safari_notes.php'))->up();
    }

    public function test_notes_add_new_safaris_and_complete_the_5_day_programme(): void
    {
        $tour = $this->oldInstall();
        $this->runMigration();

        $this->assertNotNull(Tour::where('slug', 'safari-tanzania-6-giorni')->first());
        $this->assertNotNull(Tour::where('slug', 'safari-ngorongoro-tarangire-2-giorni')->first());

        $tour->refresh();
        $this->assertSame(5, $tour->itinerary()->count());
        $this->assertStringContainsString('Marera Valley Lodge', $tour->overview);
        $this->assertSame('4 notti in lodge e campo tendato (sistemazione standard)', $tour->inclusions()->where('type', 'included')->orderBy('sort_order')->first()->text);
        $this->assertSame(1, $tour->inclusions()->where('type', 'excluded')->count());
        $this->assertStringNotContainsString('Not overwritten', $tour->review_notes);
        $this->assertNull($tour->price, 'No price may be invented');

        $this->get(route('tours.show', $tour))->assertOk()->assertSee('Cratere di Ngorongoro – Serengeti')->assertSee('Tanzania Bush Camps');
        $this->get(route('tours.show', 'safari-tanzania-6-giorni'))->assertOk()->assertSee('Planet Lodge');

        // Running it again changes nothing
        $this->runMigration();
        $this->assertSame(5, $tour->fresh()->itinerary()->count());
        $this->assertSame(1, Tour::where('slug', 'safari-tanzania-6-giorni')->count());
    }

    public function test_texts_edited_in_the_admin_are_kept(): void
    {
        $tour = $this->oldInstall('<p>Testo scritto dal titolare.</p>');
        $tour->itinerary()->create(['day_number' => 1, 'title' => 'Giorno scritto dal titolare', 'sort_order' => 0]);

        $this->runMigration();

        $tour->refresh();
        $this->assertSame('<p>Testo scritto dal titolare.</p>', $tour->overview);
        $this->assertSame(['Giorno scritto dal titolare'], $tour->itinerary()->pluck('title')->all());
        $this->assertStringContainsString('overview', $tour->review_notes);
        $this->assertStringContainsString('itinerary', $tour->review_notes);
    }

    public function test_fresh_install_is_left_to_the_seeder(): void
    {
        $this->runMigration();
        $this->assertSame(0, Tour::count());
    }
}
