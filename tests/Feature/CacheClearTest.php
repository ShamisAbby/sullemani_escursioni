<?php

namespace Tests\Feature;

use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CacheClearTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_super_admin_can_clear_caches(): void
    {
        Cache::put('marker', 'x');
        $this->actingAs($this->admin(['bookings', 'tours', 'content']))->post(route('admin.maintenance.cache'))->assertForbidden();
        $this->assertSame('x', Cache::get('marker'));
    }

    public function test_page_lists_the_caches(): void
    {
        $this->actingAs($this->superAdmin())->get(route('admin.maintenance.index'))->assertOk()
            ->assertSee('Website &amp; server cache', false)->assertSee('Clear all caches')
            ->assertSee('Website data')->assertSee('Page templates')->assertSee('Configuration &amp; routes', false)->assertSee('PHP code cache (server)');
    }

    public function test_clear_all_empties_the_data_cache_and_compiled_views_and_logs_it(): void
    {
        Cache::put('marker', 'x');
        $view = storage_path('framework/views/test-marker.php');
        file_put_contents($view, '<?php // compiled');

        $this->actingAs($this->superAdmin())->post(route('admin.maintenance.cache'), ['type' => 'all'])
            ->assertRedirect()->assertSessionHas('success', 'Caches cleared.')->assertSessionHas('cache_results')
            ->assertHeader('X-LiteSpeed-Purge', '*');

        $this->assertNull(Cache::get('marker'));
        $this->assertFileDoesNotExist($view);
        $this->assertDatabaseHas('activity_logs', ['action' => 'maintenance.cache', 'description' => 'All caches cleared']);
    }

    public function test_a_single_cache_can_be_cleared(): void
    {
        Cache::put('marker', 'x');
        $owner = $this->superAdmin();
        $this->actingAs($owner)->post(route('admin.maintenance.cache'), ['type' => 'data'])
            ->assertSessionHas('success', 'Website data cleared.');
        $this->assertNull(Cache::get('marker'));

        $this->actingAs($owner)->post(route('admin.maintenance.cache'), ['type' => 'nonsense'])->assertSessionHasErrors('type');
    }

    public function test_the_smtp_password_never_ends_up_in_the_configuration_cache(): void
    {
        $this->actingAs($this->superAdmin())->put(route('admin.settings.update', 'email'), [
            'mail_enabled' => '1', 'mail_host' => 'smtp.hostinger.com', 'mail_port' => '465', 'mail_encryption' => 'ssl',
            'mail_username' => 'info@example.com', 'mail_password' => 'Very-Secret-123', 'mail_from_address' => 'info@example.com',
        ]);
        Settings::flush();
        $this->assertSame('smtp.hostinger.com', \App\Support\MailSettings::status()['host']); // settings are in use

        Artisan::call('config:cache');
        $cached = file_get_contents($this->app->getCachedConfigPath());
        Artisan::call('config:clear');

        $this->assertStringNotContainsString('Very-Secret-123', $cached);
    }
}
