<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prices that depend on the size of the group (e.g. a safari: total for 2, 3, 4… people).
 * Stored as [{"people": 2, "total": 2250}, …] – the total price for the whole group.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->json('group_prices')->nullable()->after('price_note');
        });
        Schema::table('tour_options', function (Blueprint $table) {
            $table->json('group_prices')->nullable()->after('child_price');
        });
    }

    public function down(): void
    {
        Schema::table('tour_options', fn (Blueprint $table) => $table->dropColumn('group_prices'));
        Schema::table('tours', fn (Blueprint $table) => $table->dropColumn('group_prices'));
    }
};
