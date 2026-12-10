<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Remember when (and by whom) an inquiry was first opened in the admin. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->timestamp('opened_at')->nullable()->after('handled_by');
            $table->foreignId('opened_by')->nullable()->after('opened_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('opened_by');
            $table->dropColumn('opened_at');
        });
    }
};
