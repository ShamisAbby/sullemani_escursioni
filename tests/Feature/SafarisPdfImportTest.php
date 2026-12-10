<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Tour;
use App\Support\GroupPrices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Safari packages and group-size prices from info/Safaris.pdf. */
class SafarisPdfImportTest extends TestCase
{
    use RefreshDatabase;

    private const NEW = ['safari-tarangire-2-giorni', 'safari-serengeti-ngorongoro-4-giorni', 'safari-serengeti-volo-2-notti'];

    private const PRICED = ['safari-tarangire-ngorongoro-3-giorni', 'safari-serengeti-ngorongoro-tarangire-5-giorni', 'safari-serengeti-5-giorni',
        'safari-tanzania-6-giorni', 'safari-nyerere-giornata', 'safari-mikumi'];

    /** A website installed before Safaris.pdf: no new packages, no prices on the safaris. */
    private function oldInstall(): void
    {
        $this->artisan('content:import-tours')->assertSuccessful();
        Tour::whereIn('slug', self::NEW)->get()->each->forceDelete();
        foreach (Tour::with('options')->whereIn('slug', self::PRICED)->get() as $tour) {
            $tour->update(['group_prices' => null, 'price' => null, 'price_basis' => null, 'currency' => 'USD']);
            if ($tour->slug === 'safari-nyerere-giornata') {
                $tour->options()->delete();
            }
            if ($tour->slug === 'safari-tarangire-ngorongoro-3-giorni') {
                $tour->update(['duration_label' => '3 giorni']);
            }
            foreach ($tour->options as $o) {
                $o->update(['price' => null, 'price_basis' => null, 'name' => str_replace(' (condiviso)', '', $o->name)]);
            }
        }
    }

    private function migrate(): void
    {
        (require database_path('migrations/2026_11_26_000200_import_safaris_pdf.php'))->up();
    }

    public function test_group_prices_are_read_from_admin_text(): void
    {
        [$rows, $invalid] = GroupPrices::parse("2 = 2250\n3 persone: € 3.300\n4: 3,700\n\n6 = 5030.50\nnonsense");
        $this->assertSame([[2, 2250.0], [3, 3300.0], [4, 3700.0], [6, 5030.5]], array_map(fn ($r) => [$r['people'], $r['total']], $rows));
        $this->assertSame(['nonsense'], $invalid);
        $this->assertSame("2 = 2250\n3 = 3300\n4 = 3700\n6 = 5030.5", GroupPrices::toText($rows));
        $this->assertSame(838.33, GroupPrices::lowestPerPerson([['people' => 2, 'total' => 2250], ['people' => 6, 'total' => 5030]]));
    }

    public function test_the_migration_adds_new_safaris_and_prices_to_an_existing_site(): void
    {
        $this->oldInstall();
        $this->migrate();

        foreach (self::NEW as $slug) {
            $tour = Tour::where('slug', $slug)->first();
            $this->assertNotNull($tour, $slug);
            $this->assertSame('EUR', $tour->currency);
            $this->assertNotEmpty($tour->group_prices);
        }
        $this->assertSame(2250.0, GroupPrices::totalFor(Tour::where('slug', 'safari-tarangire-2-giorni')->first()->group_prices, 2));

        $three = Tour::where('slug', 'safari-tarangire-ngorongoro-3-giorni')->first();
        $this->assertSame(5450.0, GroupPrices::totalFor($three->group_prices, 6));
        $this->assertSame('3 giorni / 2 notti', $three->duration_label);
        $this->assertSame('EUR', $three->currency);
        $this->assertStringContainsString('Safaris.pdf', $three->review_notes);

        $nyerere = Tour::with('options')->where('slug', 'safari-nyerere-giornata')->first();
        $this->assertSame(['Safari condiviso', 'Safari privato'], $nyerere->options->pluck('name')->all());
        $this->assertSame(900.0, GroupPrices::totalFor($nyerere->options[0]->group_prices, 2));

        $mikumi = Tour::with('options')->where('slug', 'safari-mikumi')->first();
        $this->assertSame([400.0, 550.0, 700.0], $mikumi->options->map(fn ($o) => (float) $o->price)->all());
        $this->assertSame('Safari in giornata a Mikumi (condiviso)', $mikumi->options[0]->name);
        $this->assertSame('da € 400', $mikumi->priceLabel());
    }

    public function test_prices_entered_in_the_admin_are_not_overwritten(): void
    {
        $this->oldInstall();
        $tour = Tour::where('slug', 'safari-serengeti-5-giorni')->first();
        $tour->update(['price' => 2400, 'currency' => 'USD', 'price_basis' => 'per_person']);

        $this->migrate();

        $tour->refresh();
        $this->assertSame('2400.00', $tour->price);
        $this->assertSame('USD', $tour->currency);
        $this->assertEmpty($tour->group_prices);
        $this->assertStringContainsString('Not changed because they had been edited', $tour->review_notes);
    }

    public function test_running_the_migration_twice_changes_nothing_more(): void
    {
        $this->oldInstall();
        $this->migrate();
        $count = Tour::count();
        $this->migrate();

        $this->assertSame($count, Tour::count());
        $this->assertCount(2, Tour::where('slug', 'safari-nyerere-giornata')->first()->options);
    }

    public function test_tour_page_shows_the_price_table_and_the_booking_total_uses_the_group_size(): void
    {
        $this->artisan('content:import-tours')->assertSuccessful();
        $tour = Tour::where('slug', 'safari-tarangire-2-giorni')->first();

        $this->get(route('tours.show', $tour))->assertOk()
            ->assertSee('Prezzi per numero di persone')->assertSee('€ 2.250')->assertSee('€ 838,33')
            ->assertSee('Safari al Tarangire');

        // 3 adults + 1 child = 4 people → € 3,700 (server-side price, never from the browser)
        $this->post(route('bookings.store', $tour), $this->bookingPayload(['adults' => 3, 'children' => 1]))->assertRedirect(route('bookings.thanks'));
        $booking = Booking::latest('id')->first();
        $this->assertSame('3700.00', $booking->estimated_total);
        $this->assertSame('EUR', $booking->currency);

        // 9 people: not in the table → no total is invented
        $this->post(route('bookings.store', $tour), $this->bookingPayload(['adults' => 9]))->assertRedirect(route('bookings.thanks'));
        $this->assertNull(Booking::latest('id')->first()->estimated_total);
    }

    public function test_admin_can_edit_group_prices_and_bad_lines_are_rejected(): void
    {
        $this->artisan('content:import-tours')->assertSuccessful();
        $tour = Tour::with('options')->where('slug', 'safari-tarangire-2-giorni')->first();
        $admin = $this->admin(['tours']);

        $this->actingAs($admin)->get(route('admin.tours.edit', $tour))->assertOk()->assertSee('Price by group size')->assertSee("2 = 2250", false);

        $payload = fn (string $prices) => [
            'title' => $tour->title, 'slug' => $tour->slug, 'summary' => $tour->summary, 'category_id' => $tour->category_id,
            'currency' => 'EUR', 'status' => 'published', 'group_prices' => $prices,
        ];
        $this->actingAs($admin)->put(route('admin.tours.update', $tour), $payload('2 = 2300'))->assertSessionHasNoErrors();
        $this->assertSame([['people' => 2, 'total' => 2300]], $tour->fresh()->group_prices);

        $this->actingAs($admin)->put(route('admin.tours.update', $tour), $payload("2 = 2300\ntwo people 900"))->assertSessionHasErrors('group_prices');
    }
}
