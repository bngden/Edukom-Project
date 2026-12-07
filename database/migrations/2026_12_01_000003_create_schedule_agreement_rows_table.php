<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baris jadwal kesepakatan (AD-06, TA-R4). Dibuat setelah tabel kelompok karena merujuk learning_groups.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Baris jadwal: satu program dari katalog, satu kelompok Final, satu hari, satu jam mulai (AC-AD-06.6).
        // Jam selesai tidak disimpan (jam mulai + durasi sesi).
        Schema::create('schedule_agreement_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_agreement_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('learning_group_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedTinyInteger('weekday');        // 1 Senin … 6 Sabtu
            $table->time('starts_at');

            $table->unique(['schedule_agreement_id', 'learning_group_id', 'weekday', 'starts_at'], 'agreement_rows_unique');
            $table->index('program_id', 'agreement_rows_program_index');
            $table->index('learning_group_id', 'agreement_rows_group_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_agreement_rows');
    }
};
