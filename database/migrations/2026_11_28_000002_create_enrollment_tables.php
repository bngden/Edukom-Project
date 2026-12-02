<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AD-02: formulir peserta dari sekolah, kelas, identitas siswa, dan keikutsertaan per tahun ajaran.
 *
 * Identitas siswa (students) dipisah dari keikutsertaannya (student_enrollments) karena satu siswa
 * hanya punya satu keikutsertaan per sekolah dan tahun ajaran (AC-ADM-02.10), sedangkan identitasnya
 * dipakai ulang antar tahun ajaran.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->char('academic_year', 9);
            $table->string('name', 50);
            // Tingkat 1-6 (SD).
            $table->unsignedTinyInteger('grade');
            $table->timestamps();

            // Nama kelas unik per sekolah + tahun ajaran; collation *_ci membuatnya tidak
            // membedakan huruf besar/kecil (AC-ADM-02.3). Spasi berlebih dirapatkan di Action.
            $table->unique(['school_id', 'academic_year', 'name']);
            $table->index(['school_id', 'academic_year', 'grade']);
        });

        Schema::create('enrollment_forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->char('academic_year', 9);
            $table->date('received_at');
            // Formulir perbaikan merujuk formulir lama; formulir lama tetap tersimpan (AC-ADM-02.2).
            $table->foreignId('supersedes_id')->nullable()->constrained('enrollment_forms')->nullOnDelete();
            // Minimal satu berkas atau satu referensi formulir (AC-ADM-02.1).
            $table->string('file_path', 255)->nullable();
            $table->string('original_name', 255)->nullable();
            $table->string('reference', 255)->nullable();
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'academic_year', 'received_at']);
        });

        // Kelas yang ikut menurut satu formulir.
        Schema::create('enrollment_form_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_form_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnUpdate()->restrictOnDelete();

            // Nama eksplisit: nama bawaan 65 karakter melebihi batas 64 MariaDB/MySQL.
            $table->unique(['enrollment_form_id', 'school_class_id'], 'enrollment_form_classes_form_class_unique');
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            // Nama yang sudah dinormalkan, untuk pencocokan identitas (AC-ADM-02.6).
            $table->string('normalized_name', 150);
            // NIS dan NISN disimpan sebagai teks agar nol di depan tidak hilang (AC-ADM-02.4).
            $table->string('nis', 30)->nullable();
            $table->string('nisn', 30)->nullable();
            $table->timestamps();

            $table->index('nisn');
            $table->index('normalized_name');
        });

        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->char('academic_year', 9);
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnUpdate()->restrictOnDelete();
            // NIS unik per sekolah dipakai aturan pencocokan (AC-ADM-02.6c/d).
            $table->string('nis', 30)->nullable();
            $table->date('started_on');
            // validated | pending_validation | withdrawn (AC-ADM-02.12).
            $table->string('status', 20)->default('validated');
            $table->date('withdrawn_on')->nullable();
            $table->string('withdraw_reason', 255)->nullable();
            $table->string('confirmation_source', 255)->nullable();
            $table->timestamps();

            // Satu siswa hanya satu keikutsertaan per sekolah + tahun ajaran (AC-ADM-02.10).
            $table->unique(['student_id', 'school_id', 'academic_year']);
            $table->index(['school_class_id', 'status']);
            $table->index(['school_id', 'academic_year', 'status']);
            $table->index(['school_id', 'nis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('students');
        Schema::dropIfExists('enrollment_form_classes');
        Schema::dropIfExists('enrollment_forms');
        Schema::dropIfExists('school_classes');
    }
};
