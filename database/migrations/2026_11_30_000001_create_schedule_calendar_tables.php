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
        // Jam sekolah per hari Senin–Sabtu, per sekolah per semester: satu jam mulai dan jam selesai per hari
        // (AC-AD-06.3).
        Schema::create('school_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->char('academic_year', 9);
            $table->string('semester', 10);
            $table->unsignedTinyInteger('weekday');        // ISO: 1 Senin … 6 Sabtu
            $table->time('starts_at');
            $table->time('ends_at');
            $table->timestamps();

            $table->unique(['school_id', 'academic_year', 'semester', 'weekday'], 'school_hours_school_term_day_unique');
        });

        // Libur nasional per tahun, berlaku untuk seluruh sekolah (AC-ADM-07.2).
        Schema::create('national_holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name', 150);
            $table->timestamps();
        });

        // Kesepakatan jadwal dari blangko (AC-AD-06.4). Boleh disimpan Belum Lengkap (kolom kosong); status Lengkap
        // dihitung, tidak disimpan (AC-AD-06.8). Perubahan atas kesepakatan Lengkap = kesepakatan baru yang merujuk
        // yang lama lewat supersedes_id; yang lama tidak diubah (AC-AD-06.9).
        Schema::create('schedule_agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->char('academic_year', 9);
            $table->string('semester', 10);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->date('agreed_on')->nullable();
            $table->string('school_representative', 150)->nullable();
            $table->string('edukom_representative', 150)->nullable();
            $table->string('blanko_path', 255)->nullable();
            $table->string('blanko_name', 255)->nullable();
            $table->foreignId('supersedes_id')->nullable()->unique()->constrained('schedule_agreements')->nullOnDelete();
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'academic_year', 'semester'], 'schedule_agreements_school_term_index');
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
        Schema::dropIfExists('schedule_agreements');
        Schema::dropIfExists('national_holidays');
        Schema::dropIfExists('school_hours');
    }
};
