<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AboutTeamPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_photo_and_caption_are_saved_and_shown_on_chi_siamo(): void
    {
        $this->seed();
        $page = Page::where('slug', 'chi-siamo')->firstOrFail();
        $media = Media::create(['disk' => 'public', 'path' => 'media/team.webp', 'original_name' => 'team.webp', 'mime_type' => 'image/webp', 'size' => 1000, 'width' => 900, 'height' => 1200, 'alt' => 'Il nostro team']);

        $this->get('/chi-siamo')->assertOk()->assertDontSee('media/team.webp');

        $admin = $this->admin(['content']);
        $this->actingAs($admin)->get(route('admin.pages.edit', $page))->assertOk()->assertSee('Team photo');
        $this->actingAs($admin)->put(route('admin.pages.update', $page), [
            'title' => $page->title, 'slug' => $page->slug, 'template' => 'about', 'excerpt' => $page->excerpt,
            'body' => $page->body, 'status' => 'published', 'team_image_id' => $media->id, 'team_caption' => 'Sullemani e il team',
        ])->assertSessionHasNoErrors();

        $this->assertSame($media->id, $page->fresh()->team_image_id);
        auth()->logout();
        $this->get('/chi-siamo')->assertOk()->assertSee('media/team.webp')->assertSee('Sullemani e il team');

        // An image used as team photo cannot be deleted from the library
        $this->actingAs($this->admin(['media']))->delete(route('admin.media.destroy', $media))->assertSessionHas('error');
    }
}
