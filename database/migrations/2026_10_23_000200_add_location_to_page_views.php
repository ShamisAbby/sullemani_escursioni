<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('page_views', function (Blueprint $table) {
            // Approximate location of the visitor (the IP address itself is never stored)
            $table->char('country', 2)->nullable()->after('lang');
            $table->string('city', 80)->nullable()->after('country');
            $table->decimal('latitude', 7, 4)->nullable()->after('city');
            $table->decimal('longitude', 7, 4)->nullable()->after('latitude');
            $table->index(['viewed_on', 'country']);
        });
    }

    public function down(): void
    {
        Schema::table('page_views', function (Blueprint $table) {
            $table->dropIndex(['viewed_on', 'country']);
            $table->dropColumn(['country', 'city', 'latitude', 'longitude']);
        });
    }
};
