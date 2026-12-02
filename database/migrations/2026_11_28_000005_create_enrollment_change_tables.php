<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AD-02 lanjutan: perubahan keikutsertaan siswa (AC-ADM-02.13, 02.14, 02.17).
 *
 * `student_enrollment_changes` menyimpan riwayat setiap perubahan beserta pelakunya.
 * `student_enrollment_periods` menyimpan setiap periode aktif, karena siswa yang keluar lalu
 * kembali memakai keikutsertaan yang sama (AC-ADM-02.17) sehingga satu keikutsertaan dapat
 * memiliki beberapa periode aktif.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_enrollment_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_enrollment_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            // class_transfer | withdrawal | reactivation
            $table->string('type', 20);
            $table->date('effective_from');
            $table->foreignId('from_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->foreignId('to_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->string('reason', 255)->nullable();
            // Wajib untuk semua jenis perubahan (AC-ADM-02.13, 02.17).
            $table->string('confirmation_source', 255);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Dua perubahan untuk siswa yang sama dengan tanggal berlaku sama ditolak (AC-ADM-02.13).
            $table->unique(['student_enrollment_id', 'effective_from'], 'enrollment_changes_unique_date');
            // Nama eksplisit pada dua indeks ini: nama bawaan melebihi batas 64 karakter MariaDB/MySQL.
            $table->index(['student_enrollment_id', 'effective_from', 'id'], 'enrollment_changes_from_id_index');
        });

        Schema::create('student_enrollment_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_enrollment_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->date('started_on');
            // Null berarti masih aktif; diisi tanggal berlaku saat siswa keluar.
            $table->date('ended_on')->nullable();
            $table->timestamps();

            $table->index(['student_enrollment_id', 'started_on'], 'enrollment_periods_started_on_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_enrollment_periods');
        Schema::dropIfExists('student_enrollment_changes');
    }
};
