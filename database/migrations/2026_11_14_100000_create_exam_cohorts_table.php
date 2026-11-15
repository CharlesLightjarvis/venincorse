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
        Schema::create('exam_cohorts', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 10);
            $table->string('level', 5);
            $table->string('scope', 10);
            $table->string('format', 10);
            $table->string('pace', 20);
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

            $table->index(['is_published', 'provider', 'level', 'starts_at']);
        });

        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_cohort_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('kind', 20);
            $table->timestamp('starts_at')->index();
            $table->unsignedSmallInteger('duration_minutes');
            $table->string('meeting_url', 2048)->nullable();
            $table->timestamps();

            $table->unique(['exam_cohort_id', 'position']);
        });

        Schema::create('exam_enrollments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('exam_cohort_id')->constrained()->restrictOnDelete();
            $table->string('status', 30)->default('pending');
            $table->text('goal');
            $table->date('exam_date')->nullable();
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

            $table->index(['exam_cohort_id', 'status']);
            $table->index(['status', 'expires_at']);
            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_enrollments');
        Schema::dropIfExists('exam_sessions');
        Schema::dropIfExists('exam_cohorts');
    }
};
