<?php

namespace Tests\Feature;

use App\Notifications\AdminResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_password_field_has_a_show_password_button(): void
    {
        $this->get(route('admin.login'))->assertOk()->assertSee('aria-label="Show password"', false);
        $this->get(route('admin.password.reset', ['token' => 'x', 'email' => 'a@example.com']))->assertSee('aria-label="Show password"', false);

        $owner = $this->superAdmin();
        $pages = [
            route('admin.profile.edit') => 3,          // current, new, repeat
            route('admin.users.create') => 2,          // password, repeat
            route('admin.settings.edit', 'email') => 1, // mailbox password
        ];
        foreach ($pages as $url => $count) {
            $html = $this->actingAs($owner)->get($url)->assertOk()->getContent();
            $this->assertSame($count, substr_count($html, 'aria-label="Show password"'), $url);
            $this->assertSame(substr_count($html, 'type="password"'), substr_count($html, 'aria-label="Show password"'), $url);
        }
    }

    public function test_forgotten_password_can_be_reset_by_email(): void
    {
        Notification::fake();
        $admin = $this->admin(['bookings'], ['email' => 'amina@example.com', 'password' => 'OldPassword123']);

        $this->post(route('admin.password.email'), ['email' => 'amina@example.com'])
            ->assertSessionHas('status');
        // Same answer for an unknown address (nobody can find out which emails have an account)
        $this->post(route('admin.password.email'), ['email' => 'nobody@example.com'])->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($admin, AdminResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });
        Notification::assertSentTimes(AdminResetPassword::class, 1);

        $this->get(route('admin.password.reset', ['token' => $token, 'email' => $admin->email]))->assertOk();
        $this->post(route('admin.password.update'), [
            'token' => $token, 'email' => $admin->email, 'password' => 'NewPassword456', 'password_confirmation' => 'NewPassword456',
        ])->assertRedirect(route('admin.login'));

        $this->assertTrue(Hash::check('NewPassword456', $admin->fresh()->password));
        $this->post(route('admin.login'), ['email' => $admin->email, 'password' => 'NewPassword456'])->assertRedirect();
        $this->assertAuthenticatedAs($admin->fresh());
    }

    public function test_super_admin_can_email_a_reset_link_to_another_administrator(): void
    {
        Notification::fake();
        $owner = $this->superAdmin();
        $admin = $this->admin(['tours'], ['email' => 'staff@example.com']);

        $this->actingAs($owner)->get(route('admin.users.index'))->assertSee('Reset password');

        $this->actingAs($owner)->post(route('admin.users.password-reset', $admin))
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'staff@example.com'));
        Notification::assertSentTo($admin, AdminResetPassword::class);
        $this->assertDatabaseHas('activity_logs', ['action' => 'users.password_reset_sent']);
        // The current password still works until they choose a new one
        $this->assertNotNull($admin->fresh()->password);
    }

    public function test_reset_email_is_not_sent_to_deactivated_accounts_or_by_other_admins(): void
    {
        Notification::fake();
        $owner = $this->superAdmin();
        $inactive = $this->admin(['tours'], ['is_active' => false]);
        $other = $this->admin(['tours']);

        $this->actingAs($owner)->post(route('admin.users.password-reset', $inactive))->assertSessionHas('error');
        $this->actingAs($this->admin(['bookings']))->post(route('admin.users.password-reset', $other))->assertForbidden();
        Notification::assertNothingSent();
    }
}
