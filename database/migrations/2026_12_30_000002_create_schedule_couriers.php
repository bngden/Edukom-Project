<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Batch 10: kurir per hari pada jadwal (jam antar dan jemput) dan penggantian untuk satu Pertemuan.
 * Hanya menambah dua tabel; tidak menyentuh tabel distribusi yang ada. down() hanya membuang dua tabel ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_courier_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('schedules')->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->foreignId('courier_id')->constrained('users');
            $table->time('delivery_time');
            $table->time('pickup_time')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->unique(['schedule_id', 'weekday']);
        });

        Schema::create('schedule_meeting_couriers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained('meetings')->cascadeOnDelete();
            $table->foreignId('courier_id')->constrained('users');
            $table->time('delivery_time');
            $table->time('pickup_time')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamp('needs_review_at')->nullable();
            $table->string('review_note', 255)->nullable();
            $table->timestamps();
            $table->unique('meeting_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_meeting_couriers');
        Schema::dropIfExists('schedule_courier_days');
    }
};
