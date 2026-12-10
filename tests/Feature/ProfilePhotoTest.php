<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_any_admin_can_upload_change_and_remove_their_own_photo(): void
    {
        Storage::fake('public');
        $admin = $this->admin([]); // no module permissions needed

        $this->actingAs($admin)->post(route('admin.profile.avatar'), ['avatar' => UploadedFile::fake()->image('me.jpg', 1200, 800)])
            ->assertSessionHas('success');

        $path = $admin->fresh()->avatar_path;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([320, 320], [$w, $h], 'cropped to a square');

        $this->actingAs($admin)->get(route('admin.profile.edit'))->assertOk()->assertSee($admin->fresh()->avatarUrl());
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee($admin->fresh()->avatarUrl());

        // Changing it removes the old file
        $this->actingAs($admin)->post(route('admin.profile.avatar'), ['avatar' => UploadedFile::fake()->image('new.png', 400, 400)]);
        Storage::disk('public')->assertMissing($path);

        $this->actingAs($admin)->delete(route('admin.profile.avatar.destroy'))->assertSessionHas('success');
        $this->assertNull($admin->fresh()->avatar_path);
        $this->assertCount(0, Storage::disk('public')->allFiles('avatars'));
    }

    public function test_invalid_files_are_rejected(): void
    {
        Storage::fake('public');
        $admin = $this->admin([]);

        $this->actingAs($admin)->post(route('admin.profile.avatar'), ['avatar' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors('avatar');
        $this->actingAs($admin)->post(route('admin.profile.avatar'), ['avatar' => UploadedFile::fake()->image('tiny.jpg', 50, 50)])
            ->assertSessionHasErrors('avatar');
        $this->assertNull($admin->fresh()->avatar_path);
    }

    public function test_guests_cannot_upload(): void
    {
        $this->post(route('admin.profile.avatar'))->assertRedirect(route('admin.login'));
    }
}
