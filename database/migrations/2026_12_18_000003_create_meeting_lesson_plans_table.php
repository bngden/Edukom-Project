<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Berversi: tiap simpan menambah baris, tidak menimpa (AC-TN-03.2).
        Schema::create('meeting_lesson_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tutor_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->text('content');
            $table->timestamp('saved_at');
            $table->timestamps();
            $table->unique(['meeting_id', 'tutor_id', 'version']);
        });

        Schema::create('lesson_plan_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tutor_id')->constrained()->cascadeOnDelete();
            $table->timestamp('sent_at');
            $table->unique(['meeting_id', 'tutor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_plan_reminders');
        Schema::dropIfExists('meeting_lesson_plans');
    }
};
