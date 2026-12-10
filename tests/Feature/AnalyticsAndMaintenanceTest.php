<?php

namespace Tests\Feature;

use App\Models\PageView;
use App\Support\Analytics;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsAndMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

    protected function visit(string $uri, array $headers = [])
    {
        return $this->withHeaders(array_merge(['User-Agent' => self::BROWSER, 'Accept-Language' => 'it-IT,it;q=0.9'], $headers))->get($uri);
    }

    /* ---------------- Tracking ---------------- */

    public function test_public_page_views_are_recorded_without_storing_ip_or_user_agent(): void
    {
        $tour = $this->tour(['status' => 'published']);

        $this->visit('/', ['Referer' => 'https://www.google.com/'])->assertOk();
        $this->visit('/escursioni/'.$tour->slug, ['Referer' => url('/')])->assertOk();

        $this->assertSame(2, PageView::count());
        $home = PageView::where('path', '/')->first();
        $this->assertSame('Google', $home->source);
        $this->assertSame('mobile', $home->device);
        $this->assertSame('it', $home->lang);
        $this->assertSame(64, strlen($home->visitor_hash));
        $this->assertStringNotContainsString('127.0.0.1', json_encode(PageView::all()));
        $this->assertStringNotContainsString('iPhone', json_encode(PageView::all()));

        $tourView = PageView::where('tour_id', $tour->id)->first();
        $this->assertNotNull($tourView);
        $this->assertNull($tourView->source, 'internal navigation is not a traffic source');
        $this->assertSame($home->visitor_hash, $tourView->visitor_hash, 'same device, same day = same visitor');
    }

    public function test_bots_admin_pages_staff_and_errors_are_not_recorded(): void
    {
        $this->visit('/', ['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)']);
        $this->visit('/', ['User-Agent' => 'WhatsApp/2.23.20.0']);
        $this->visit('/admin/login');
        $this->visit('/pagina-che-non-esiste')->assertNotFound();
        $this->visit('/robots.txt');
        $this->withHeaders(['User-Agent' => self::BROWSER])->actingAs($this->admin())->get('/');

        $this->assertSame(0, PageView::count());
    }

    public function test_analytics_report_counts_daily_visitors_views_and_conversion(): void
    {
        $tour = $this->tour(['status' => 'published']);
        $today = now()->toDateString();
        foreach ([['a', '/'], ['a', '/escursioni'], ['b', '/'], ['c', '/']] as [$who, $path]) {
            PageView::create(['viewed_on' => $today, 'hour' => 10, 'visitor_hash' => str_repeat($who, 64), 'path' => $path, 'device' => 'desktop', 'source' => 'Direct']);
        }
        PageView::create(['viewed_on' => now()->subDay()->toDateString(), 'hour' => 9, 'visitor_hash' => str_repeat('a', 64), 'path' => '/', 'device' => 'mobile', 'source' => 'Google']);
        $this->post(route('bookings.store', $tour), $this->bookingPayload())->assertRedirect();
        $this->assertSame(1, \App\Models\Booking::count());
        PageView::where('path', '/escursioni/'.$tour->slug)->delete(); // the thank-you redirect is not a page view, but keep the data set exact

        $today = new Analytics('today');
        $s = $today->summary();
        $this->assertSame(3, $s['visitors']['value']);
        $this->assertSame(4, $s['views']['value']);
        $this->assertSame(1, $s['bookings']['value']);
        $this->assertEquals(33.3, $s['conversion']['value']);
        $this->assertEquals(200, $s['visitors']['change']); // 1 visitor yesterday -> 3 today
        $this->assertCount(24, $today->series());
        $this->assertSame('hour', $today->granularity);

        $week = new Analytics('week');
        $this->assertSame(4, $week->summary()['visitors']['value'], 'visitors are counted once per day');
        $this->assertCount(7, $week->series());
        $this->assertSame('/', $week->topPages()->first()->path);

        $this->assertSame('month', (new Analytics('year'))->granularity);
        $this->assertCount(12, (new Analytics('year'))->series());
    }

    public function test_custom_ranges_are_sanitised(): void
    {
        $a = new Analytics('custom', '2026-01-20', '2026-01-10'); // reversed
        $this->assertSame('2026-01-10', $a->from->toDateString());
        $this->assertSame('2026-01-20', $a->to->toDateString());
        $this->assertCount(11, $a->series());

        $future = new Analytics('custom', now()->subDays(3)->toDateString(), now()->addYear()->toDateString());
        $this->assertTrue($future->to->isToday());

        $huge = new Analytics('custom', '2010-01-01', now()->toDateString());
        $this->assertLessThanOrEqual(Analytics::MAX_CUSTOM_DAYS, $huge->days());

        $garbage = new Analytics('custom', 'not-a-date', '<script>');
        $this->assertTrue($garbage->to->isToday());
    }

    public function test_analytics_page_and_dashboard_section_respect_permissions(): void
    {
        $this->actingAs($this->admin(['bookings']))->get(route('admin.analytics.index'))->assertForbidden();
        $this->actingAs($this->admin(['bookings']))->get(route('admin.dashboard'))->assertOk()->assertDontSee('Website analytics');

        $analyst = $this->admin(['analytics']);
        $this->actingAs($analyst)->get(route('admin.analytics.index'))->assertOk()->assertSee('Traffic over time');
        $this->actingAs($analyst)->get(route('admin.analytics.index', ['periodo' => 'custom', 'dal' => '2026-01-01', 'al' => '2026-02-15']))->assertOk()->assertSee('1 Jan – 15 Feb 2026');
        foreach (['today', 'week', 'month', 'year'] as $period) {
            $this->actingAs($analyst)->get(route('admin.dashboard', ['periodo' => $period]))->assertOk()->assertSee('Website analytics');
        }
    }

    /* ---------------- Maintenance mode ---------------- */

    public function test_only_the_super_admin_can_toggle_maintenance_mode(): void
    {
        $this->actingAs($this->admin(['bookings', 'tours', 'content']))
            ->put(route('admin.maintenance.toggle'), ['enabled' => 1])->assertForbidden();
        $this->assertFalse(Settings::get('maintenance_enabled') === '1');

        $owner = $this->superAdmin();
        $this->actingAs($owner)->get(route('admin.maintenance.index'))->assertOk()->assertSee('Maintenance mode')->assertSee('Off – website online');
        $this->actingAs($owner)->put(route('admin.maintenance.toggle'), ['enabled' => 1, 'maintenance_message' => 'Torniamo alle 18:00.'])
            ->assertSessionHas('success');

        Settings::flush();
        $this->assertSame('1', Settings::get('maintenance_enabled'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'maintenance.mode', 'description' => 'Maintenance mode turned on']);
        $this->actingAs($owner)->get(route('admin.maintenance.index'))->assertSee('On – website offline');
    }

    public function test_visitors_get_a_503_page_while_admin_and_staff_keep_access(): void
    {
        $tour = $this->tour(['status' => 'published']);
        Settings::set(['maintenance_enabled' => '1', 'maintenance_message' => 'Torniamo alle 18:00.']);

        $this->visit('/')->assertStatus(503)->assertHeader('Retry-After')->assertSee('Torniamo subito')->assertSee('Torniamo alle 18:00.');
        $this->visit('/escursioni/'.$tour->slug)->assertStatus(503);
        $this->post(route('bookings.store', $tour), [])->assertStatus(503);
        $this->visit('/robots.txt')->assertOk();
        $this->visit('/admin/login')->assertOk();
        $this->assertSame(0, PageView::count(), 'maintenance page views are not counted');

        $owner = $this->superAdmin();
        $this->actingAs($owner)->get('/')->assertOk()->assertSee('Maintenance mode is ON');
        $this->actingAs($owner)->get(route('admin.dashboard'))->assertOk()->assertSee('Maintenance mode on');
        $this->actingAs($owner)->get(route('admin.maintenance.preview'))->assertOk()->assertSee('Torniamo alle 18:00.');

        $this->actingAs($owner)->put(route('admin.maintenance.toggle'), ['enabled' => 0])->assertSessionHas('success');
        auth()->logout();
        Settings::flush();
        $this->visit('/')->assertOk();
    }
}
