<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cookie-less, privacy-friendly website statistics.
 * No IP address or user agent is stored: visitors are identified by a hash that changes every day.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->date('viewed_on');
            $table->unsignedTinyInteger('hour');
            $table->char('visitor_hash', 64);
            $table->string('path', 255);
            $table->foreignId('tour_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 80)->nullable(); // external referrer / "Direct" for entry pages, null for internal navigation
            $table->string('device', 10);
            $table->string('lang', 5)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['viewed_on', 'visitor_hash']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
    }
};
