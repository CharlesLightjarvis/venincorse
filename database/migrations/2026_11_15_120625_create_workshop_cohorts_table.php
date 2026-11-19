<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('workshop_cohorts', function (Blueprint $table) {
            $table->id();
            $table->string('theme', 20);
            $table->string('level', 5);
            $table->string('format', 10);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->unsignedTinyInteger('capacity');
            $table->unsignedInteger('price_cents');
            $table->string('currency', 3);
            $table->string('meeting_url', 2048)->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamp('cancelled_at')->nullable()->index();
            $table->string('cancellation_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['is_published', 'theme', 'level', 'starts_at']);
        });

        Schema::create('workshop_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workshop_cohort_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->timestamp('starts_at')->index();
            $table->unsignedSmallInteger('duration_minutes');
            $table->string('meeting_url', 2048)->nullable();
            $table->timestamp('cancelled_at')->nullable()->index();
            $table->string('cancellation_reason', 500)->nullable();
            $table->text('summary')->nullable();
            $table->text('homework')->nullable();
            $table->timestamps();

            $table->unique(['workshop_cohort_id', 'position']);
        });

        Schema::create('workshop_enrollments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('workshop_cohort_id')->constrained()->restrictOnDelete();
            $table->string('status', 30)->default('pending');
            $table->string('payment_method', 20)->default('stripe');
            $table->string('payment_reference', 255)->nullable();
            $table->text('goal');
            $table->string('timezone', 80);
            $table->unsignedInteger('amount_cents');
            $table->string('currency', 3);
            $table->timestamp('expires_at');
            $table->timestamp('checkout_started_at')->nullable();
            $table->string('stripe_session_id')->nullable()->unique();
            $table->text('checkout_url')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->unsignedInteger('refunded_cents')->default(0);
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason', 500)->nullable();
            $table->timestamp('terms_accepted_at');
            $table->string('terms_version', 20);
            $table->timestamp('early_start_requested_at')->nullable();
            $table->timestamps();

            $table->index(['workshop_cohort_id', 'status']);
            $table->index(['status', 'expires_at']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('workshop_session_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workshop_session_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('workshop_enrollment_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->timestamps();

            $table->unique(['workshop_session_id', 'workshop_enrollment_id'], 'workshop_attendances_session_enrollment_unique');
            $table->index('workshop_enrollment_id');
        });

        Schema::create('workshop_manuals', function (Blueprint $table) {
            $table->id();
            $table->string('theme', 20);
            $table->string('level', 5);
            $table->string('path');
            $table->string('original_name');
            $table->unsignedBigInteger('size');
            $table->timestamps();

            $table->unique(['theme', 'level']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workshop_manuals');
        Schema::dropIfExists('workshop_session_attendances');
        Schema::dropIfExists('workshop_enrollments');
        Schema::dropIfExists('workshop_sessions');
        Schema::dropIfExists('workshop_cohorts');
    }
};
