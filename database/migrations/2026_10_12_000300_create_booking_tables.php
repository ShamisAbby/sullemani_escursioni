<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('tour_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('tour_option_id')->nullable()->constrained('tour_options')->nullOnDelete();

            // Snapshot of what the traveller requested (kept even if the tour changes later)
            $table->string('tour_title');
            $table->string('option_name')->nullable();
            $table->date('travel_date');
            $table->unsignedSmallInteger('adults')->default(1);
            $table->unsignedSmallInteger('children')->default(0);

            $table->string('full_name', 120);
            $table->string('email');
            $table->string('phone', 40);
            $table->string('country', 80)->nullable();
            $table->string('pickup_location')->nullable();
            $table->text('special_requests')->nullable();
            // email | phone | whatsapp
            $table->string('preferred_contact', 20)->default('email');
            $table->timestamp('privacy_accepted_at');

            // Pricing snapshot computed on the server at submission time
            $table->decimal('unit_price', 10, 2)->nullable();
            $table->decimal('child_unit_price', 10, 2)->nullable();
            $table->string('price_basis', 20)->nullable();
            $table->char('currency', 3)->nullable();
            $table->decimal('estimated_total', 10, 2)->nullable();

            // Values agreed by the team when confirming
            $table->decimal('final_price', 10, 2)->nullable();
            $table->char('final_currency', 3)->nullable();
            $table->date('confirmed_date')->nullable();
            $table->string('confirmed_pickup')->nullable();
            $table->text('confirmation_message')->nullable();

            // pending | under_review | awaiting_payment | confirmed | rejected | cancelled | completed
            $table->string('status', 30)->default('pending')->index();
            // unpaid | deposit | paid | refunded
            $table->string('payment_status', 20)->default('unpaid');
            $table->decimal('amount_paid', 10, 2)->nullable();
            $table->string('payment_notes')->nullable();

            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('confirmation_pdf_path')->nullable();
            $table->timestamp('confirmation_sent_at')->nullable();

            // Hash of the submission used to block accidental double submissions
            $table->string('submission_hash', 64)->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });

        Schema::create('booking_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('booking_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email');
            $table->string('phone', 40)->nullable();
            $table->foreignId('tour_id')->nullable()->constrained()->nullOnDelete();
            $table->string('tour_title')->nullable();
            $table->string('preferred_dates', 120)->nullable();
            $table->unsignedSmallInteger('travelers')->nullable();
            $table->text('message');
            // contact | quote
            $table->string('type', 20)->default('contact');
            // new | in_progress | replied | closed
            $table->string('status', 20)->default('new')->index();
            $table->text('internal_notes')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('privacy_accepted_at');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('email_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('inquiry_id')->nullable()->constrained()->cascadeOnDelete();
            // booking_received | booking_admin | booking_confirmed | inquiry_admin | inquiry_received | booking_message
            $table->string('type', 40)->index();
            $table->string('recipient');
            $table->string('subject');
            // queued | sent | failed
            $table->string('status', 20)->default('queued')->index();
            $table->text('error')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->json('payload')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_logs');
        Schema::dropIfExists('inquiries');
        Schema::dropIfExists('booking_notes');
        Schema::dropIfExists('booking_status_histories');
        Schema::dropIfExists('bookings');
    }
};
