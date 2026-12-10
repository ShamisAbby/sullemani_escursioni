<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Support\MailSettings;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class MailSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $extra = []): array
    {
        return array_merge([
            'mail_enabled' => '1',
            'mail_host' => 'smtp.hostinger.com',
            'mail_port' => '465',
            'mail_encryption' => 'ssl',
            'mail_username' => 'info@sullemaniescursionizanzibar.com',
            'mail_password' => 'S3cret-Pass!',
            'mail_from_address' => 'info@sullemaniescursionizanzibar.com',
            'mail_from_name' => 'Sullemani Escursioni',
        ], $extra);
    }

    public function test_only_the_super_admin_can_open_and_save_email_settings(): void
    {
        $admin = $this->admin(['bookings', 'tours', 'content', 'analytics']);
        $this->actingAs($admin)->get(route('admin.settings.edit', 'email'))->assertForbidden();
        $this->actingAs($admin)->put(route('admin.settings.update', 'email'), $this->payload())->assertForbidden();
        $this->assertNull(Setting::where('key', 'mail_host')->first());
    }

    public function test_settings_are_saved_with_the_password_encrypted_and_never_shown(): void
    {
        $owner = $this->superAdmin();
        $this->actingAs($owner)->get(route('admin.settings.edit', 'email'))->assertOk()->assertSee('Outgoing email (SMTP)')->assertSee('smtp.hostinger.com');

        $this->actingAs($owner)->put(route('admin.settings.update', 'email'), $this->payload())->assertRedirect()->assertSessionHas('success');

        $stored = Setting::where('key', 'mail_password_enc')->value('value');
        $this->assertNotEmpty($stored);
        $this->assertStringNotContainsString('S3cret-Pass!', $stored);
        $this->assertSame('S3cret-Pass!', Crypt::decryptString($stored));
        $this->assertStringNotContainsString('S3cret-Pass!', json_encode(\App\Models\ActivityLog::all()));

        $page = $this->actingAs($owner)->get(route('admin.settings.edit', 'email'))->assertOk();
        $page->assertDontSee('S3cret-Pass!')->assertDontSee($stored)->assertSee('saved – leave empty to keep');
    }

    public function test_an_empty_password_keeps_the_saved_one(): void
    {
        $owner = $this->superAdmin();
        $this->actingAs($owner)->put(route('admin.settings.update', 'email'), $this->payload());
        $this->actingAs($owner)->put(route('admin.settings.update', 'email'), $this->payload(['mail_password' => '', 'mail_from_name' => 'Nuovo nome']))->assertSessionHasNoErrors();

        Settings::flush();
        $this->assertSame('S3cret-Pass!', MailSettings::password());
        $this->assertSame('Nuovo nome', Settings::get('mail_from_name'));
    }

    public function test_required_fields_are_checked_when_switched_on(): void
    {
        $this->actingAs($this->superAdmin())->put(route('admin.settings.update', 'email'), $this->payload(['mail_host' => '', 'mail_password' => '', 'mail_from_address' => 'not-an-email']))
            ->assertSessionHasErrors(['mail_host', 'mail_password', 'mail_from_address']);
    }

    public function test_saved_settings_replace_the_env_mail_configuration(): void
    {
        $this->actingAs($this->superAdmin())->put(route('admin.settings.update', 'email'), $this->payload());
        Settings::flush();
        MailSettings::apply();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('smtp.hostinger.com', config('mail.mailers.smtp.host'));
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertSame('info@sullemaniescursionizanzibar.com', config('mail.mailers.smtp.username'));
        $this->assertSame('S3cret-Pass!', config('mail.mailers.smtp.password'));
        $this->assertSame('info@sullemaniescursionizanzibar.com', config('mail.from.address'));
        $this->assertSame('Sullemani Escursioni', config('mail.from.name'));
    }

    public function test_settings_are_applied_when_the_mailer_is_used(): void
    {
        $this->actingAs($this->superAdmin())->put(route('admin.settings.update', 'email'), $this->payload());
        Settings::flush();
        app()->forgetInstance('mail.manager');
        \Illuminate\Support\Facades\Mail::clearResolvedInstances();

        app('mail.manager'); // first use of the mailer

        $this->assertSame('smtp.hostinger.com', config('mail.mailers.smtp.host'));
        $this->assertSame('smtp', config('mail.default'));
    }

    public function test_switched_off_settings_leave_the_env_configuration(): void
    {
        $before = config('mail.default');
        $this->actingAs($this->superAdmin())->put(route('admin.settings.update', 'email'), $this->payload(['mail_enabled' => '0']));
        Settings::flush();
        MailSettings::apply();

        $this->assertSame($before, config('mail.default'));
    }
}
