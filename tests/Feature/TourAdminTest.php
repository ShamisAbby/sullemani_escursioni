<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\Category;
use App\Models\Media;
use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TourAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Escursione a Kwale',
            'slug' => '',
            'summary' => 'Breve descrizione.',
            'overview' => "<p>Testo</p><script>alert('x')</script><a href=\"javascript:alert(1)\" onclick=\"x()\">link</a>",
            'highlights' => "Primo punto\nSecondo punto",
            'currency' => 'USD',
            'price' => '',
            'status' => 'published',
            'options' => [
                ['name' => 'Con pranzo', 'price' => '60', 'price_basis' => 'per_person', 'included' => 'Pranzo', 'is_active' => '1', 'is_default' => '1'],
                ['name' => 'Senza pranzo', 'price' => '', 'is_active' => '1', 'is_default' => '0'],
            ],
            'itinerary' => [['title' => 'Partenza in barca', 'description' => 'Si parte.']],
            'inclusions' => [
                ['type' => 'included', 'text' => 'Guida', 'needs_review' => '1'],
                ['type' => 'excluded', 'text' => 'Spese personali', 'needs_review' => '0'],
            ],
            'faqs' => [['question' => 'Il pranzo è incluso?', 'answer' => 'Solo nell\'opzione con pranzo.', 'is_published' => '1']],
        ], $overrides);
    }

    public function test_admin_with_tour_permission_can_create_a_complete_tour(): void
    {
        $admin = $this->admin(['tours']);

        $this->actingAs($admin)->post(route('admin.tours.store'), $this->payload())->assertSessionHasNoErrors();

        $tour = Tour::with(['options', 'itinerary', 'inclusions', 'faqs'])->firstOrFail();
        $this->assertSame('escursione-a-kwale', $tour->slug);
        $this->assertNull($tour->price);
        $this->assertSame(['Primo punto', 'Secondo punto'], $tour->highlights);
        $this->assertCount(2, $tour->options);
        $this->assertSame(['Pranzo'], $tour->options->first()->included);
        $this->assertTrue($tour->options->first()->is_default);
        $this->assertCount(1, $tour->itinerary);
        $this->assertTrue($tour->inclusions->firstWhere('text', 'Guida')->needs_review);
        $this->assertNotNull($tour->published_at);

        // Rich text is sanitised
        $this->assertStringNotContainsString('<script', $tour->overview);
        $this->assertStringNotContainsString('javascript:', $tour->overview);
        $this->assertStringNotContainsString('onclick', $tour->overview);

        $this->get('/escursioni/escursione-a-kwale')->assertOk()->assertSee('Spese personali')->assertSee('US$ 60');
    }

    public function test_zero_prices_are_rejected(): void
    {
        $this->actingAs($this->admin(['tours']))->post(route('admin.tours.store'), $this->payload(['price' => '0']))
            ->assertSessionHasErrors('price');
    }

    public function test_editing_keeps_option_ids_so_bookings_stay_linked(): void
    {
        $admin = $this->admin(['tours']);
        $this->actingAs($admin)->post(route('admin.tours.store'), $this->payload());
        $tour = Tour::with('options')->firstOrFail();
        $firstId = $tour->options->first()->id;

        $payload = $this->payload(['slug' => $tour->slug]);
        $payload['options'][0]['id'] = $firstId;
        $payload['options'][0]['price'] = '75';
        unset($payload['options'][1]);

        $this->actingAs($admin)->put(route('admin.tours.update', $tour), $payload)->assertSessionHasNoErrors();

        $tour->refresh()->load('options');
        $this->assertCount(1, $tour->options);
        $this->assertSame($firstId, $tour->options->first()->id);
        $this->assertSame('75.00', (string) $tour->options->first()->price);
    }

    public function test_duplicate_status_and_delete(): void
    {
        $admin = $this->admin(['tours']);
        $this->actingAs($admin)->post(route('admin.tours.store'), $this->payload());
        $tour = Tour::firstOrFail();

        $this->actingAs($admin)->post(route('admin.tours.duplicate', $tour))->assertRedirect();
        $copy = Tour::where('id', '!=', $tour->id)->firstOrFail();
        $this->assertSame(ContentStatus::Draft, $copy->status);
        $this->assertSame($tour->options()->count(), $copy->options()->count());
        $this->assertStringEndsWith('-copia', $copy->slug);

        $this->actingAs($admin)->patch(route('admin.tours.status', $tour), ['status' => 'unpublished']);
        $this->get('/escursioni/'.$tour->slug)->assertNotFound();

        $this->actingAs($admin)->delete(route('admin.tours.destroy', $tour));
        $this->assertSoftDeleted($tour);
    }

    public function test_media_upload_creates_responsive_variants(): void
    {
        Storage::fake('public');
        $admin = $this->admin(['media']);

        $this->actingAs($admin)->post(route('admin.media.store'), [
            'files' => [UploadedFile::fake()->image('spiaggia.jpg', 1600, 1000)],
            'alt' => 'Spiaggia di Nungwi',
        ])->assertSessionHasNoErrors();

        $media = Media::firstOrFail();
        $this->assertSame(1600, $media->width);
        Storage::disk('public')->assertExists($media->path);
        Storage::disk('public')->assertExists(\App\Services\MediaService::variantPath($media->path, 'sm'));
        Storage::disk('public')->assertExists(\App\Services\MediaService::variantPath($media->path, 'md'));
        $this->assertStringContainsString('640w', $media->srcset());

        // Non-image uploads are refused
        $this->actingAs($admin)->post(route('admin.media.store'), [
            'files' => [UploadedFile::fake()->create('script.php', 10, 'text/x-php')],
        ])->assertSessionHasErrors('files.0');
    }

    public function test_media_in_use_cannot_be_deleted(): void
    {
        Storage::fake('public');
        $admin = $this->admin(['media', 'tours']);
        $this->actingAs($admin)->post(route('admin.media.store'), ['files' => [UploadedFile::fake()->image('a.jpg', 800, 600)]]);
        $media = Media::firstOrFail();
        $this->tour(['featured_image_id' => $media->id]);

        $this->actingAs($admin)->delete(route('admin.media.destroy', $media))->assertSessionHas('error');
        $this->assertModelExists($media);
    }

    public function test_category_slug_change_creates_redirect(): void
    {
        $admin = $this->admin(['taxonomies']);
        $category = Category::create(['name' => 'Mare', 'slug' => 'mare', 'is_published' => true]);

        $this->actingAs($admin)->put(route('admin.categories.update', $category), ['name' => 'Mare', 'slug' => 'escursioni-mare', 'is_published' => '1'])
            ->assertSessionHasNoErrors();

        $this->get('/categorie/mare')->assertRedirect('/categorie/escursioni-mare');
    }

    public function test_cms_page_slug_cannot_take_over_reserved_routes(): void
    {
        $this->actingAs($this->admin(['content']))->post(route('admin.pages.store'), [
            'title' => 'Escursioni', 'slug' => 'escursioni', 'template' => 'default', 'status' => 'published',
        ])->assertSessionHasErrors('slug');
    }

    public function test_import_command_is_idempotent_and_preserves_admin_edits(): void
    {
        $this->artisan('content:import-tours')->assertSuccessful();
        $this->assertSame(22, Tour::count());

        $tour = Tour::where('slug', 'safari-blue-zanzibar')->firstOrFail();
        $tour->update(['title' => 'Titolo modificato dal titolare']);

        $this->artisan('content:import-tours')->assertSuccessful();
        $this->assertSame(22, Tour::count());
        $this->assertSame('Titolo modificato dal titolare', $tour->fresh()->title);
        $this->assertSame(0, Tour::whereNotNull('price')->count(), 'No price may be invented by the import');
    }
}
