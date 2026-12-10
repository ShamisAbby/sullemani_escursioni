<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Each admin can receive new booking / inquiry notifications at an address of their choice. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('notify_bookings')->default(false)->after('avatar_path');
            $table->boolean('notify_inquiries')->default(false)->after('notify_bookings');
            $table->string('notification_email')->nullable()->after('notify_inquiries');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['notify_bookings', 'notify_inquiries', 'notification_email']);
        });
    }
};
