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
        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->timestamp('cancelled_at')->nullable()->index();
            $table->string('cancellation_reason', 500)->nullable();
        });

        Schema::create('exam_session_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('exam_enrollment_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->timestamps();

            $table->unique(['exam_session_id', 'exam_enrollment_id'], 'exam_session_attendances_session_enrollment_unique');
            $table->index('exam_enrollment_id');
        });

        Schema::create('exam_manuals', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 10);
            $table->string('level', 5);
            $table->string('type', 20);
            $table->string('path');
            $table->string('original_name');
            $table->unsignedBigInteger('size');
            $table->timestamps();

            $table->unique(['provider', 'level', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_manuals');
        Schema::dropIfExists('exam_session_attendances');
        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->dropColumn(['cancelled_at', 'cancellation_reason']);
        });
    }
};
