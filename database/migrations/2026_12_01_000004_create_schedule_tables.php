<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jadwal per kesepakatan, baris jadwal (tentor per baris kesepakatan), Pertemuan, dan tentor per Pertemuan (AD-07).
 *
 * Jam selesai disimpan pada Pertemuan (jam mulai + durasi sesi saat dibentuk), karena durasi sesi adalah parameter
 * berversi: Pertemuan yang sudah dibentuk tidak berubah panjang bila Owner mengubah durasi kemudian.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Satu jadwal = satu kesepakatan Lengkap (AC-AD-07.1). Status draft → ready (Siap Terbit) → published (AD-08).
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('schedule_agreement_id')->unique()->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->char('academic_year', 9);
            $table->string('semester', 10);
            $table->string('status', 12)->default('draft');
            $table->dateTime('completed_at', 6)->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            // Penerbitan (AD-08): konfirmasi laptop Belum Diperiksa, Kembalikan ke Draf beserta catatan, dan terbit.
            $table->dateTime('laptop_check_confirmed_at', 6)->nullable();
            $table->foreignId('laptop_check_confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('return_note')->nullable();
            $table->dateTime('returned_at', 6)->nullable();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('published_at', 6)->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'academic_year', 'semester'], 'schedules_school_term_index');
        });

        // Tentor yang ditunjuk untuk satu baris kesepakatan. Tanggal yang dilewati disimpan per baris (AC-AD-07.4).
        Schema::create('schedule_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('schedule_agreement_row_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('tutor_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('second_tutor_id')->nullable()->constrained('tutors')->cascadeOnUpdate()->restrictOnDelete();
            $table->json('skipped_dates')->nullable();
            $table->timestamps();

            $table->unique(['schedule_id', 'schedule_agreement_row_id'], 'schedule_rows_schedule_row_unique');
        });

        // Pertemuan (id_pertemuan). Status draft | ready | published | cancelled.
        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('schedule_row_id')->nullable()->constrained()->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('program_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('learning_group_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->date('date');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('status', 12)->default('draft');
            $table->dateTime('published_at', 6)->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['schedule_row_id', 'date'], 'meetings_row_date_unique');
            $table->index(['date', 'status'], 'meetings_date_status_index');
            $table->index(['learning_group_id', 'date'], 'meetings_group_date_index');
            $table->index(['school_id', 'date'], 'meetings_school_date_index');
        });

        // Tentor pada Pertemuan; satu atau dua tentor yang berbeda (AC-AD-07.3). Saat terbit menjadi Penugasan Sah.
        // Dasar koordinasi wajib bila ketersediaan Belum Mengisi (AC-AD-07.6).
        Schema::create('meeting_tutors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('tutor_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedTinyInteger('position')->default(1);
            $table->string('coordination_note', 255)->nullable();
            $table->boolean('availability_unconfirmed')->default(false);
            $table->boolean('is_valid_assignment')->default(false);
            $table->timestamps();

            $table->unique(['meeting_id', 'tutor_id'], 'meeting_tutors_meeting_tutor_unique');
            $table->index(['tutor_id', 'meeting_id'], 'meeting_tutors_tutor_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meeting_tutors');
        Schema::dropIfExists('meetings');
        Schema::dropIfExists('schedule_rows');
        Schema::dropIfExists('schedules');
    }
};
