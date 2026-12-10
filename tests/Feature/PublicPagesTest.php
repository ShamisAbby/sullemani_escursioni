<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\Tour;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_main_pages_render_in_italian(): void
    {
        foreach (['/', '/escursioni', '/destinazioni', '/tour-privati', '/recensioni', '/faq', '/contatti', '/richiedi-preventivo',
            '/chi-siamo', '/privacy-policy', '/cookie-policy', '/categorie/tour-zanzibar', '/categorie/safari-in-tanzania',
            '/destinazioni/stone-town', '/grazie-prenotazione', '/grazie-contatto'] as $url) {
            $this->get($url)->assertOk()->assertSee('<html lang="it">', false);
        }
    }

    public function test_every_imported_tour_page_renders_without_inventing_prices(): void
    {
        $this->assertSame(22, Tour::count());

        // Only the safaris with prices in info/Safaris.pdf have a price; everything else stays «on request»
        $priced = Tour::with('options')->get()->filter(fn ($t) => $t->startingPrice() !== null)->pluck('slug')->sort()->values()->all();
        $this->assertSame([
            'safari-mikumi', 'safari-nyerere-giornata', 'safari-serengeti-5-giorni', 'safari-serengeti-ngorongoro-4-giorni',
            'safari-serengeti-ngorongoro-tarangire-5-giorni', 'safari-serengeti-volo-2-notti', 'safari-tanzania-6-giorni',
            'safari-tarangire-2-giorni', 'safari-tarangire-ngorongoro-3-giorni',
        ], $priced);

        foreach (Tour::all() as $tour) {
            $this->get('/escursioni/'.$tour->slug)
                ->assertOk()
                ->assertSee($tour->title)
                ->assertSee('Prezzo su richiesta')
                ->assertDontSee('US$ 0');
        }
    }

    public function test_unverified_inclusions_are_hidden_from_the_public_page(): void
    {
        $tour = Tour::where('slug', 'nyange-prison-island')->firstOrFail();
        $this->assertTrue($tour->inclusions()->where('needs_review', true)->where('text', 'Gita in barca')->exists());

        $this->get('/escursioni/nyange-prison-island')
            ->assertSee('Pranzo')
            ->assertDontSee('Gita in barca</li>', false);
    }

    public function test_draft_tours_are_not_public_but_admins_can_preview_them(): void
    {
        $tour = $this->tour(['status' => ContentStatus::Draft, 'title' => 'Tour in bozza']);

        $this->get('/escursioni/'.$tour->slug)->assertNotFound();
        $this->actingAs($this->superAdmin())->get(route('admin.tours.preview', $tour))->assertOk()->assertSee('Admin preview');
    }

    public function test_unknown_page_returns_custom_404(): void
    {
        $this->get('/pagina-che-non-esiste')->assertNotFound()->assertSee('Questa pagina non esiste');
    }

    public function test_draft_legal_pages_are_not_public(): void
    {
        $this->get('/termini-e-condizioni')->assertNotFound();
    }

    public function test_seo_metadata_canonical_and_structured_data(): void
    {
        $this->get('/escursioni/safari-blue-zanzibar')
            ->assertSee('<link rel="canonical" href="'.url('/escursioni/safari-blue-zanzibar').'">', false)
            ->assertSee('<meta name="description"', false)
            ->assertSee('"@type":"TouristTrip"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            // No offer/rating markup without real prices and reviews
            ->assertDontSee('"@type":"Offer"', false)
            ->assertDontSee('AggregateRating', false);
    }

    public function test_sitemap_lists_published_tours_and_robots_blocks_non_production(): void
    {
        $this->get('/sitemap.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(url('/escursioni/safari-blue-zanzibar'), false)
            ->assertDontSee('termini-e-condizioni', false);

        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
    }

    public function test_slug_change_creates_a_redirect(): void
    {
        $tour = Tour::where('slug', 'safari-blue-zanzibar')->firstOrFail();
        $tour->update(['slug' => 'safari-blue']);

        $this->get('/escursioni/safari-blue-zanzibar')->assertRedirect('/escursioni/safari-blue')->assertStatus(301);
    }

    public function test_whatsapp_button_uses_click_to_chat_only_when_number_is_set(): void
    {
        $this->get('/')->assertDontSee('wa.me', false);

        \App\Support\Settings::set(['whatsapp_number' => '+255 777 000 111']);

        $this->get('/')->assertSee('https://wa.me/255777000111?text=', false);
    }

    public function test_tour_filters_work(): void
    {
        // Only look at the page content: the header mega menu lists every tour.
        $main = \Illuminate\Support\Str::between($this->get('/escursioni?categoria=safari-in-tanzania')->assertOk()->getContent(), '<main', '</main>');
        $this->assertStringContainsString('Safari a Mikumi', $main);
        $this->assertStringNotContainsString('Safari Blue con pranzo', $main);
        $this->get('/escursioni?q=Pungume')->assertOk()->assertSee('Pungume Island');
    }

    public function test_escursioni_mega_menu_lists_categories_and_tours(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $menu = \Illuminate\Support\Str::between($html, 'id="mega-escursioni"', '</header>');

        $this->assertStringContainsString('Esplora tutte le escursioni', $menu);
        $this->assertStringContainsString('Tour di Zanzibar', $menu);
        $this->assertStringContainsString('Safari a Mikumi', $menu);
        $this->assertStringContainsString(route('categories.show', 'safari-in-tanzania'), $menu);
    }
}
