<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pembagian kelompok dan rencana sesi (AD-04 / ADM-04). Nama indeks ditulis eksplisit agar < 64 karakter.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Satu pembagian = satu cakupan (satu kelas atau gabungan kelas bertingkat sama) pada satu sekolah
        // dan tahun ajaran (ADM-04). L, S, B disimpan agar kapasitas C dapat dihitung ulang dan diperiksa.
        Schema::create('group_divisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->char('academic_year', 9);
            $table->unsignedTinyInteger('grade');
            $table->unsignedSmallInteger('laptops_per_group');      // L
            $table->unsignedSmallInteger('students_per_laptop');    // S
            $table->unsignedSmallInteger('max_members');            // B
            $table->string('status', 10)->default('draft');         // draft | final
            $table->date('finalized_on')->nullable();               // tanggal berlaku keanggotaan awal
            $table->dateTime('finalized_at', 6)->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'academic_year', 'status'], 'group_divisions_school_year_index');
        });

        // Kelas dalam cakupan. Satu kelas hanya boleh pada satu pembagian (kelas milik satu tahun ajaran).
        Schema::create('group_division_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_division_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('school_class_id')->unique('group_division_classes_class_unique')
                ->constrained('school_classes')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('learning_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_division_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('name', 50);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['group_division_id', 'name'], 'learning_groups_division_name_unique');
        });

        // Keanggotaan bertanggal berlaku (AC-ADM-04.7): baris lama ditutup (ended_on), tidak dihapus, sehingga
        // Pertemuan sebelum tanggal berlaku tetap memakai keanggotaan lama.
        Schema::create('group_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_group_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->date('effective_from')->nullable();             // null selama pembagian masih draf
            $table->date('ended_on')->nullable();                   // eksklusif: berhenti mulai tanggal ini
            $table->string('reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['learning_group_id', 'effective_from'], 'group_memberships_group_from_index');
            $table->index(['student_id', 'effective_from'], 'group_memberships_student_from_index');
        });

        // Rencana sesi (AC-ADM-04.9, 04.11): seluruh masukan dan hasil disimpan; tidak membentuk jadwal.
        Schema::create('session_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->char('academic_year', 9);
            $table->string('semester', 10);
            $table->json('inputs');
            $table->json('result');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'academic_year', 'semester'], 'session_plans_school_term_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_plans');
        Schema::dropIfExists('group_memberships');
        Schema::dropIfExists('learning_groups');
        Schema::dropIfExists('group_division_classes');
        Schema::dropIfExists('group_divisions');
    }
};
