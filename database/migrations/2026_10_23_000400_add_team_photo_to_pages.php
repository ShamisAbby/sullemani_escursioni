<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Team photo + caption for the «Chi siamo» page (template «about»). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->foreignId('team_image_id')->nullable()->after('hero_image_id')->constrained('media')->nullOnDelete();
            $table->string('team_caption', 190)->nullable()->after('team_image_id');
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('team_image_id');
            $table->dropColumn('team_caption');
        });
    }
};
