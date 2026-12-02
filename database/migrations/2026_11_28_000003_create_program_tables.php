<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AD-03: katalog program dan penetapan program per sekolah + semester.
 *
 * Satu penetapan dipakai bersama seluruh peserta program yang sama, tanpa salinan per siswa
 * (AC-ADM-03.4); cakupannya disimpan sebagai daftar kelas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            // Kode unik; collation *_ci membuatnya tidak membedakan huruf besar/kecil (AC-ADM-03.1).
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            // Tingkat sasaran 1-6; minimum tidak boleh lebih besar dari maksimum (AC-ADM-03.1).
            $table->unsignedTinyInteger('min_grade');
            $table->unsignedTinyInteger('max_grade');
            $table->unsignedSmallInteger('planned_meetings');
            $table->boolean('is_active')->default(true);
            $table->dateTime('deactivated_at', 6)->nullable();
            $table->timestamps();

            $table->index(['is_active', 'code']);
        });

        Schema::create('program_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->char('academic_year', 9);
            // odd | even (satu penetapan per semester).
            $table->string('semester', 10);
            $table->text('coordination_note')->nullable();
            $table->timestamps();

            // Satu program hanya ditetapkan sekali per sekolah + tahun ajaran + semester.
            $table->unique(['program_id', 'school_id', 'academic_year', 'semester'], 'program_assignments_unique');
            $table->index(['school_id', 'academic_year', 'semester']);
        });

        // Cakupan penetapan: kelas yang termasuk. Tanggal berlaku agar perubahan cakupan punya
        // riwayat dan boleh mundur (AC-ADM-03.6).
        Schema::create('program_assignment_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_assignment_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnUpdate()->restrictOnDelete();
            $table->date('effective_from');
            $table->date('removed_from')->nullable();
            $table->timestamps();

            // Nama eksplisit: nama bawaan 69 karakter melebihi batas 64 MariaDB/MySQL.
            $table->index(['program_assignment_id', 'effective_from'], 'program_assignment_classes_assignment_from_index');
            $table->index('school_class_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_assignment_classes');
        Schema::dropIfExists('program_assignments');
        Schema::dropIfExists('programs');
    }
};
