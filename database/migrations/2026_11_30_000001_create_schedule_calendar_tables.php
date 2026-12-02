<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kesepakatan jadwal, jam sekolah, libur nasional, dan tanggal tidak efektif (AD-06 / ADM-07).
 *
 * Jam disimpan sebagai TIME (Asia/Jakarta). Jam selesai sesi tidak disimpan: selalu jam mulai +
 * parameter session_duration_minutes. Nama indeks ditulis eksplisit agar di bawah 64 karakter.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Rentang jam sekolah per hari, per sekolah per semester (AC-ADM-07.2). Satu hari boleh lebih dari
        // satu rentang (ada istirahat); sesi harus muat utuh dalam satu rentang (AC-ADM-04.10c).
        Schema::create('school_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->char('academic_year', 9);
            $table->string('semester', 10);
            $table->unsignedTinyInteger('weekday');        // ISO: 1 Senin … 7 Minggu
            $table->time('starts_at');
            $table->time('ends_at');
            $table->timestamps();

            $table->index(['school_id', 'academic_year', 'semester', 'weekday'], 'school_hours_school_term_day_index');
        });

        // Libur nasional per tahun, berlaku untuk seluruh sekolah (AC-ADM-07.2).
        Schema::create('national_holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name', 150);
            $table->timestamps();
        });

        // Kesepakatan jadwal (AC-ADM-07.1). Perubahan hari/jam/kelas = kesepakatan baru yang merujuk
        // kesepakatan lama lewat supersedes_id; kesepakatan lama tidak diubah.
        Schema::create('schedule_agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->char('academic_year', 9);
            $table->string('semester', 10);
            $table->date('agreed_on');
            $table->string('school_representative', 150);
            $table->string('edukom_representative', 150);
            $table->foreignId('supersedes_id')->nullable()->unique()->constrained('schedule_agreements')->nullOnDelete();
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'academic_year', 'semester'], 'schedule_agreements_school_term_index');
        });

        // Hari dan jam mulai yang disepakati; satu kesepakatan boleh beberapa hari.
        Schema::create('schedule_agreement_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_agreement_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->time('starts_at');

            $table->unique(['schedule_agreement_id', 'weekday', 'starts_at'], 'agreement_slots_unique');
        });

        Schema::create('schedule_agreement_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_agreement_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnUpdate()->restrictOnDelete();

            $table->unique(['schedule_agreement_id', 'school_class_id'], 'agreement_classes_unique');
            $table->index('school_class_id', 'agreement_classes_class_index');
        });

        // Tanggal tidak efektif per sekolah (AC-ADM-07.3). Jam kosong = sepanjang hari.
        Schema::create('non_effective_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('description', 255);
            $table->string('source', 150);
            $table->string('scope', 20);                   // whole_school | grades | classes
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'starts_on', 'ends_on'], 'non_effective_dates_school_range_index');
        });

        // Sasaran cakupan: tingkat (grade) atau kelas tertentu. Kosong untuk seluruh sekolah.
        Schema::create('non_effective_date_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('non_effective_date_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->unsignedTinyInteger('grade')->nullable();
            $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->cascadeOnUpdate()->restrictOnDelete();

            $table->index('non_effective_date_id', 'non_effective_targets_date_index');
            $table->index('school_class_id', 'non_effective_targets_class_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('non_effective_date_targets');
        Schema::dropIfExists('non_effective_dates');
        Schema::dropIfExists('schedule_agreement_classes');
        Schema::dropIfExists('schedule_agreement_slots');
        Schema::dropIfExists('schedule_agreements');
        Schema::dropIfExists('national_holidays');
        Schema::dropIfExists('school_hours');
    }
};
