<?php

use App\Models\MenuItem;
use Illuminate\Database\Migrations\Migration;

/**
 * Removes «Recensioni» from the top navigation (owner's request, 23/10/2026).
 * The item is only deactivated, not deleted: it can be switched back on in Admin → Menus.
 * The reviews page and the footer link stay.
 */
return new class extends Migration
{
    public function up(): void
    {
        MenuItem::where('location', 'header')->where('url', '/recensioni')->update(['is_active' => false]);
    }

    public function down(): void
    {
        MenuItem::where('location', 'header')->where('url', '/recensioni')->update(['is_active' => true]);
    }
};
