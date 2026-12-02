<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Draf jadwal, Pertemuan, dan tentor per Pertemuan (AD-07 / ADM-08). Nama indeks eksplisit agar < 64 karakter.
 *
 * Jam selesai disimpan pada Pertemuan (jam mulai + durasi sesi saat dibentuk), karena durasi sesi adalah parameter
 * berversi: Pertemuan yang sudah dibentuk tidak boleh berubah panjang bila Owner mengubah durasi kemudian.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Satu draf = satu kelompok + satu penetapan program + tentor + tanggal/pola. Diterbitkan sebagai satu kesatuan
        // (AC-ADM-08.10).
        Schema::create('schedule_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->char('academic_year', 9);
            $table->string('semester', 10);
            $table->foreignId('program_assignment_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('learning_group_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('tutor_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('second_tutor_id')->nullable()->constrained('tutors')->cascadeOnUpdate()->restrictOnDelete();
            $table->time('starts_at');
            // Pola mingguan (hari ISO) atau satu tanggal: bila weekday kosong, first_date = last_date.
            $table->unsignedTinyInteger('weekday')->nullable();
            $table->date('first_date');
            $table->date('last_date');
            // Tanggal yang dilewati saat pembentukan beserta alasannya (AC-ADM-08.2).
            $table->json('skipped_dates')->nullable();
            $table->string('status', 12)->default('draft');          // draft | published
            $table->dateTime('published_at', 6)->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'academic_year', 'semester', 'status'], 'schedule_drafts_school_term_index');
        });

        // Pertemuan (id_pertemuan). Status DRAFT, PUBLISHED, CANCELLED (ADM-08).
        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_draft_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('program_assignment_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('learning_group_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->date('date');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('status', 12)->default('draft');          // draft | published | cancelled
            $table->dateTime('published_at', 6)->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Pembentukan ulang dari pola yang sama tidak membuat duplikat (AC-ADM-08.2).
            $table->unique(['schedule_draft_id', 'date'], 'meetings_draft_date_unique');
            $table->index(['date', 'status'], 'meetings_date_status_index');
            $table->index(['learning_group_id', 'date'], 'meetings_group_date_index');
            $table->index(['school_id', 'date'], 'meetings_school_date_index');
        });

        // Tentor pada Pertemuan; satu atau dua tentor yang berbeda (AC-ADM-08.3). Saat terbit, baris ini menjadi
        // Penugasan Sah (is_valid_assignment). Dasar koordinasi wajib bila ketersediaan Belum Mengisi (AC-ADM-08.5 j).
        Schema::create('meeting_tutors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('tutor_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedTinyInteger('position')->default(1);    // 1 = tentor utama, 2 = tentor kedua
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
        Schema::dropIfExists('schedule_drafts');
    }
};
