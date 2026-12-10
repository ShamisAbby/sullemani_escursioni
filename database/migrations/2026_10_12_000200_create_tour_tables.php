<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tours', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            // Reference to the source document (e.g. "PDF n. 7") to keep content traceable
            $table->string('source_ref', 100)->nullable();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('destination_id')->nullable()->constrained('destinations')->nullOnDelete();
            $table->string('tagline')->nullable();
            $table->text('summary')->nullable();
            $table->longText('overview')->nullable();
            $table->foreignId('featured_image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignId('og_image_id')->nullable()->constrained('media')->nullOnDelete();

            // hours | days
            $table->string('duration_unit', 10)->nullable();
            $table->decimal('duration_value', 5, 1)->nullable();
            $table->string('duration_label')->nullable();
            $table->text('departure_info')->nullable();
            $table->text('return_info')->nullable();
            $table->text('meeting_point')->nullable();
            $table->text('availability_info')->nullable();

            $table->json('activities')->nullable();
            $table->json('highlights')->nullable();
            $table->json('what_to_bring')->nullable();
            $table->json('important_info')->nullable();

            // Pricing: NULL price means "Prezzo su richiesta"
            $table->decimal('price', 10, 2)->nullable();
            $table->char('currency', 3)->default('USD');
            // per_person | per_group | per_vehicle
            $table->string('price_basis', 20)->nullable();
            $table->decimal('child_price', 10, 2)->nullable();
            $table->string('child_price_note')->nullable();
            $table->string('price_note')->nullable();
            $table->unsignedSmallInteger('min_participants')->nullable();
            $table->unsignedSmallInteger('max_participants')->nullable();

            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_private_available')->default(false);
            // draft | published | unpublished
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedInteger('sort_order')->default(0);

            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            // Internal list of target search phrases (not printed as hidden keywords)
            $table->text('seo_keywords')->nullable();
            // Admin-only notes about missing / conflicting / unverified information
            $table->text('review_notes')->nullable();

            $table->timestamp('published_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('category_tour', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tour_id')->constrained()->cascadeOnDelete();
            $table->primary(['category_id', 'tour_id']);
        });

        Schema::create('destination_tour', function (Blueprint $table) {
            $table->foreignId('destination_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tour_id')->constrained()->cascadeOnDelete();
            $table->primary(['destination_id', 'tour_id']);
        });

        Schema::create('tour_related', function (Blueprint $table) {
            $table->foreignId('tour_id')->constrained('tours')->cascadeOnDelete();
            $table->foreignId('related_tour_id')->constrained('tours')->cascadeOnDelete();
            $table->primary(['tour_id', 'related_tour_id']);
        });

        Schema::create('tour_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained()->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $table->string('alt')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
        });

        Schema::create('tour_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('duration_label')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->string('price_basis', 20)->nullable();
            $table->decimal('child_price', 10, 2)->nullable();
            $table->unsignedSmallInteger('min_participants')->nullable();
            $table->unsignedSmallInteger('max_participants')->nullable();
            $table->json('included')->nullable();
            $table->text('availability_info')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('itinerary_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('day_number')->nullable();
            $table->string('time_label', 50)->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->string('duration_label', 80)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
        });

        Schema::create('tour_inclusions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->constrained()->cascadeOnDelete();
            // included | excluded
            $table->string('type', 10)->index();
            $table->string('text');
            // Unverified items are kept for the team but hidden from the public page
            $table->boolean('needs_review')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            // NULL = general FAQ shown on the FAQ page
            $table->foreignId('tour_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('group', 80)->nullable();
            $table->string('question');
            $table->text('answer');
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tour_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 80);
            $table->string('email')->nullable();
            $table->string('country', 80)->nullable();
            $table->unsignedTinyInteger('rating');
            $table->string('title', 150);
            $table->text('body');
            $table->date('travel_date')->nullable();
            // pending | approved | rejected
            $table->string('status', 20)->default('pending')->index();
            // website | imported
            $table->string('source', 30)->default('website');
            $table->string('source_note')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moderated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('tour_inclusions');
        Schema::dropIfExists('itinerary_items');
        Schema::dropIfExists('tour_options');
        Schema::dropIfExists('tour_images');
        Schema::dropIfExists('tour_related');
        Schema::dropIfExists('destination_tour');
        Schema::dropIfExists('category_tour');
        Schema::dropIfExists('tours');
    }
};
