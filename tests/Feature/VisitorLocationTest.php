<?php

namespace Tests\Feature;

use App\Models\PageView;
use App\Support\Analytics;
use App\Support\Geo\GeoIp;
use App\Support\Geo\MmdbReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VisitorLocationTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.geoip.path' => base_path('tests/fixtures/geo-test.mmdb')]);
        GeoIp::reset();
    }

    public function test_the_mmdb_reader_finds_ipv4_and_ipv6_addresses(): void
    {
        $reader = new MmdbReader(base_path('tests/fixtures/geo-test.mmdb'));

        $this->assertSame('TZ', $reader->get('41.59.200.7')['country']['iso_code']);
        $this->assertSame('Berlin', $reader->get('93.184.1.1')['city']['names']['en']);
        $this->assertSame('IT', $reader->get('2a00:1450:4001::5')['country']['iso_code']);
        $this->assertNull($reader->get('8.8.8.8'));
        $this->assertNull($reader->get('not-an-ip'));
    }

    public function test_lookup_returns_location_and_ignores_private_addresses(): void
    {
        $this->assertSame(['country' => 'TZ', 'city' => 'Paje', 'latitude' => -6.2667, 'longitude' => 39.5333], GeoIp::lookup('41.59.10.20'));
        $this->assertNull(GeoIp::lookup('127.0.0.1'));
        $this->assertNull(GeoIp::lookup('192.168.1.10'));

        config(['services.geoip.path' => storage_path('missing.mmdb')]);
        $this->assertNull(GeoIp::lookup('41.59.10.20'));
        $this->assertSame('Tanzania', GeoIp::countryName('TZ'));
    }

    public function test_visits_store_country_and_city_but_not_the_ip_address(): void
    {
        $this->withHeaders(['User-Agent' => self::BROWSER])->withServerVariables(['REMOTE_ADDR' => '41.59.10.20'])->get('/')->assertOk();

        $view = PageView::sole();
        $this->assertSame('TZ', $view->country);
        $this->assertSame('Paje', $view->city);
        $this->assertEquals(-6.2667, (float) $view->latitude);
        $this->assertStringNotContainsString('41.59.10.20', json_encode($view->getAttributes()));
    }

    public function test_cloudflare_country_header_is_used_when_the_database_has_no_answer(): void
    {
        $this->withHeaders(['User-Agent' => self::BROWSER, 'CF-IPCountry' => 'it'])->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])->get('/')->assertOk();

        $this->assertSame('IT', PageView::sole()->country);
        $this->assertNull(PageView::sole()->city);
    }

    public function test_locations_are_grouped_by_country_with_the_top_city(): void
    {
        $day = now()->toDateString();
        $add = fn ($hash, $country, $city = null, $lat = null, $lon = null) => PageView::create(['viewed_on' => $day, 'hour' => 9, 'visitor_hash' => $hash, 'path' => '/', 'device' => 'mobile', 'country' => $country, 'city' => $city, 'latitude' => $lat, 'longitude' => $lon]);

        $add('a', 'TZ', 'Paje', -6.27, 39.53);
        $add('a', 'TZ', 'Paje', -6.27, 39.53); // same visitor, second page
        $add('b', 'TZ', 'Paje', -6.27, 39.53);
        $add('c', 'TZ', 'Stone Town', -6.16, 39.19);
        $add('d', 'DE', 'Berlin', 52.52, 13.40);
        $add('e', null);

        $loc = (new Analytics('today'))->locations();

        $this->assertSame(5, $loc['total']);
        $this->assertSame(1, $loc['unknown']);
        $this->assertSame(['tz', 'de'], $loc['countries']->pluck('code')->all());
        $tz = $loc['countries']->first();
        $this->assertSame(['Tanzania', 'Paje', 3, 60.0], [$tz->name, $tz->city, $tz->visitors, $tz->share]);
        $this->assertSame(-6.27, $tz->lat);
    }

    public function test_dashboard_and_analytics_page_show_the_location_card(): void
    {
        PageView::create(['viewed_on' => now()->toDateString(), 'hour' => 9, 'visitor_hash' => 'x', 'path' => '/', 'device' => 'mobile', 'country' => 'TZ', 'city' => 'Paje', 'latitude' => -6.27, 'longitude' => 39.53]);
        $analyst = $this->admin(['analytics']);

        $this->actingAs($analyst)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Visitors by Location')->assertSee('Paje, Tanzania')->assertSee('images/flags/tz.svg', false);
        $this->actingAs($analyst)->get(route('admin.analytics.index'))->assertOk()->assertSee('Visitors by Location');

        $this->actingAs($this->admin(['bookings']))->get(route('admin.dashboard'))->assertOk()->assertDontSee('Visitors by Location');
    }

    public function test_dashboard_and_tracking_keep_working_before_the_migration_is_run(): void
    {
        \Illuminate\Support\Facades\Schema::table('page_views', function ($table) {
            $table->dropIndex(['viewed_on', 'country']);
            $table->dropColumn(['country', 'city', 'latitude', 'longitude']);
        });
        PageView::forgetSchemaCache();

        $this->withHeaders(['User-Agent' => self::BROWSER])->withServerVariables(['REMOTE_ADDR' => '41.59.10.20'])->get('/')->assertOk();
        $this->assertSame(1, PageView::count());

        $this->actingAs($this->admin(['analytics']))->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Visitors by Location')->assertSee('Location tracking is not switched on yet');

        PageView::forgetSchemaCache();
    }

    private function fakeDownload(string $body): string
    {
        $target = storage_path('framework/testing/geo/dbip.mmdb');
        @unlink($target);
        config(['services.geoip.path' => $target]);
        Http::fake(['download.db-ip.com/*' => Http::response(gzencode($body))]);

        return $target;
    }

    public function test_update_command_refuses_a_corrupt_download(): void
    {
        $target = $this->fakeDownload(random_bytes(8192));

        $this->artisan('geoip:update', ['--force' => true])->assertFailed();
        $this->assertFileDoesNotExist($target);
    }

    public function test_update_command_refuses_a_database_that_fails_the_test_lookup(): void
    {
        $target = $this->fakeDownload(file_get_contents(base_path('tests/fixtures/geo-test.mmdb'))); // has no 8.8.8.8

        $this->artisan('geoip:update', ['--force' => true])->assertFailed();
        $this->assertFileDoesNotExist($target);
    }

    public function test_update_command_installs_a_valid_database(): void
    {
        $target = $this->fakeDownload(file_get_contents(base_path('tests/fixtures/geo-update-ok.mmdb')));

        $this->artisan('geoip:update', ['--force' => true])->assertSuccessful();
        $this->assertFileExists($target);
        $this->assertSame('US', GeoIp::lookup('8.8.8.8')['country']);
        $this->artisan('geoip:update')->expectsOutput('The location database is up to date.')->assertSuccessful();
        @unlink($target);
    }
}
