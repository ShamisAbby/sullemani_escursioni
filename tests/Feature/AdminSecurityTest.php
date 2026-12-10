<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Exceptions\SuperAdminProtectionException;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/prenotazioni')->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_log_in_and_out(): void
    {
        $user = $this->admin([], ['email' => 'staff@example.com', 'password' => 'Password123']);

        $this->post(route('admin.login.attempt'), ['email' => 'staff@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('admin.login.attempt'), ['email' => 'staff@example.com', 'password' => 'Password123'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->get('/admin')->assertOk()->assertSee('Hello');

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_inactive_accounts_cannot_log_in_or_keep_their_session(): void
    {
        $user = $this->admin(['bookings'], ['email' => 'off@example.com', 'password' => 'Password123', 'is_active' => false]);

        $this->post(route('admin.login.attempt'), ['email' => 'off@example.com', 'password' => 'Password123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_login_is_rate_limited(): void
    {
        $this->admin([], ['email' => 'staff@example.com']);

        foreach (range(1, 5) as $i) {
            $this->post(route('admin.login.attempt'), ['email' => 'staff@example.com', 'password' => 'x']);
        }

        $this->post(route('admin.login.attempt'), ['email' => 'staff@example.com', 'password' => 'x'])->assertStatus(429);
    }

    public function test_module_permissions_are_enforced_on_the_server(): void
    {
        $toursOnly = $this->admin(['tours']);

        $this->actingAs($toursOnly)->get(route('admin.tours.index'))->assertOk();
        $this->actingAs($toursOnly)->get(route('admin.bookings.index'))->assertForbidden();
        $this->actingAs($toursOnly)->get(route('admin.inquiries.index'))->assertForbidden();
        $this->actingAs($toursOnly)->get(route('admin.reviews.index'))->assertForbidden();
        $this->actingAs($toursOnly)->get(route('admin.pages.index'))->assertForbidden();

        // Reserved to the Super Admin
        $this->actingAs($toursOnly)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($toursOnly)->get(route('admin.settings.edit'))->assertForbidden();
        $this->actingAs($toursOnly)->get(route('admin.activity.index'))->assertForbidden();
        $this->actingAs($toursOnly)->put(route('admin.settings.update', 'contatti'), ['whatsapp_number' => '+255777000111'])->assertForbidden();
    }

    public function test_super_admin_can_access_everything(): void
    {
        $super = $this->superAdmin();

        foreach (['admin.dashboard', 'admin.tours.index', 'admin.bookings.index', 'admin.inquiries.index', 'admin.reviews.index',
            'admin.media.index', 'admin.home.index', 'admin.pages.index', 'admin.menus.index', 'admin.seo.index',
            'admin.users.index', 'admin.activity.index', 'admin.maintenance.index', 'admin.emails.index',
            'admin.categories.index', 'admin.destinations.index', 'admin.faqs.index', 'admin.profile.edit'] as $route) {
            $this->actingAs($super)->get(route($route))->assertOk();
        }

        $this->actingAs($super)->get(route('admin.settings.edit', 'azienda'))->assertOk();
    }

    public function test_only_one_super_admin_can_exist(): void
    {
        $this->superAdmin();

        // Application-level guard
        $this->expectException(SuperAdminProtectionException::class);
        $this->superAdmin();
    }

    public function test_database_unique_index_also_blocks_a_second_super_admin(): void
    {
        $this->superAdmin();
        $other = $this->admin();

        $this->expectException(QueryException::class);
        // Bypassing the model entirely: the unique index on super_admin_slot still refuses it
        \DB::table('users')->where('id', $other->id)->update(['role' => 'super_admin', 'super_admin_slot' => 1]);
    }

    public function test_admins_cannot_promote_themselves_via_mass_assignment_or_forms(): void
    {
        $this->superAdmin();
        $admin = $this->admin(['tours'], ['email' => 'a@example.com']);

        // Profile update ignores role/permission fields
        $this->actingAs($admin)->put(route('admin.profile.update'), [
            'name' => 'Admin', 'email' => 'a@example.com', 'role' => 'super_admin', 'permissions' => ['bookings'], 'super_admin_slot' => 1,
        ])->assertSessionHasNoErrors();

        $admin->refresh();
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertSame(['tours'], $admin->permissions);

        // Mass assignment is blocked at model level
        $u = new User(['name' => 'x', 'email' => 'x@example.com', 'password' => 'secret', 'role' => 'super_admin']);
        $this->assertNotSame(Role::SuperAdmin, $u->role);
    }

    public function test_super_admin_cannot_be_demoted_deleted_or_deactivated(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super)->get(route('admin.users.edit', $super))->assertRedirect(route('admin.profile.edit'));
        $this->actingAs($super)->put(route('admin.users.update', $super), ['name' => 'x', 'email' => $super->email])->assertForbidden();
        $this->actingAs($super)->delete(route('admin.users.destroy', $super))->assertForbidden();

        $super->is_active = false;
        $super->save();
        $this->assertTrue($super->fresh()->is_active, 'The Super Admin is always active');

        try {
            $super->role = Role::Admin;
            $super->save();
            $this->fail('Demotion should be blocked');
        } catch (SuperAdminProtectionException) {
            $this->assertTrue($super->fresh()->isSuperAdmin());
        }

        $this->expectException(SuperAdminProtectionException::class);
        $super->delete();
    }

    public function test_super_admin_manages_admins_and_cannot_create_another_super_admin_from_ui(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super)->post(route('admin.users.store'), [
            'name' => 'Nuovo', 'email' => 'nuovo@example.com', 'password' => 'Password1234', 'password_confirmation' => 'Password1234',
            'permissions' => ['bookings', 'tours'], 'is_active' => '1', 'role' => 'super_admin',
        ])->assertRedirect(route('admin.users.index'));

        $created = User::where('email', 'nuovo@example.com')->firstOrFail();
        $this->assertSame(Role::Admin, $created->role);
        $this->assertSame(['bookings', 'tours'], $created->permissions);
        $this->assertSame(1, User::where('role', 'super_admin')->count());

        // Invalid permission keys are rejected
        $this->actingAs($super)->put(route('admin.users.update', $created), [
            'name' => 'Nuovo', 'email' => 'nuovo@example.com', 'permissions' => ['everything'], 'is_active' => '1',
        ])->assertSessionHasErrors('permissions.0');
    }

    public function test_create_and_recover_super_admin_commands(): void
    {
        $this->artisan('admin:create-super-admin', ['--name' => 'Titolare', '--email' => 'owner@example.com'])
            ->expectsQuestion('Password (min. 10 characters, upper and lower case letters and numbers)', 'Password1234')
            ->expectsQuestion('Repeat the password', 'Password1234')
            ->assertSuccessful();

        $this->artisan('admin:create-super-admin', ['--name' => 'Altro', '--email' => 'other@example.com'])->assertFailed();

        $admin = $this->admin([], ['email' => 'new-owner@example.com']);
        $this->artisan('admin:recover-super-admin', ['email' => 'new-owner@example.com'])
            ->expectsConfirmation('Confirm the transfer?', 'yes')
            ->assertSuccessful();

        $this->assertTrue($admin->fresh()->isSuperAdmin());
        $this->assertFalse(User::where('email', 'owner@example.com')->first()->isSuperAdmin());
        $this->assertSame(1, User::where('role', 'super_admin')->count());
    }

    public function test_admin_area_sends_noindex_and_security_headers(): void
    {
        $this->get(route('admin.login'))
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_admin_is_in_english_while_the_website_stays_italian(): void
    {
        $admin = $this->superAdmin();

        $this->get(route('admin.login'))->assertSee('Log in')->assertSee('Forgot your password?');
        $this->actingAs($admin)->get(route('admin.bookings.index'))->assertSee('Bookings')->assertSee('Pending')->assertDontSee('Prenotazioni</h1>', false);
        $this->actingAs($admin)->get(route('admin.tours.create'))->assertSee('Title (Italian)')->assertSee('Prices &amp; options', false);

        // English validation messages in the admin
        $this->actingAs($admin)->post(route('admin.tours.store'), ['title' => '', 'currency' => 'USD', 'status' => 'draft'])
            ->assertSessionHasErrors(['title' => 'The title field is required.']);

        // Public pages are still Italian
        $this->get('/contatti')->assertSee('Contatti')->assertSee('<html lang="it">', false);
        $this->post(route('inquiries.store'), [])->assertSessionHasErrors(['email' => 'Il campo email è obbligatorio.']);
    }
}
