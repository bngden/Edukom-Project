<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Batch 7: nilai mingguan per modul (teori + praktik, UTS, PAS) dan portofolio bulanan per siswa.
 * Hanya menambah tabel; tabel assessment_* yang ada tidak diubah. down() hanya membuang dua tabel baru ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools');
            $table->foreignId('program_id')->constrained('programs');
            $table->foreignId('learning_group_id')->constrained('learning_groups');
            $table->foreignId('student_id')->constrained('students');
            $table->foreignId('tutor_id')->constrained('tutors');
            $table->string('kind', 10); // weekly | uts | pas
            $table->date('week_start'); // Senin pekan nilai; UTS/PAS memakai Senin pekan ujian
            $table->unsignedSmallInteger('theory_score')->nullable();
            $table->unsignedSmallInteger('practical_score')->nullable();
            $table->string('note', 1000)->nullable();
            $table->string('theory_material', 200)->nullable();
            $table->string('practical_material', 200)->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'program_id', 'tutor_id', 'kind', 'week_start'], 'student_scores_unique');
            $table->index(['learning_group_id', 'week_start'], 'student_scores_group_week');
        });

        Schema::create('student_portfolios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools');
            $table->foreignId('program_id')->nullable()->constrained('programs');
            $table->foreignId('learning_group_id')->constrained('learning_groups');
            $table->foreignId('student_id')->constrained('students');
            $table->foreignId('tutor_id')->constrained('tutors');
            $table->date('month'); // tanggal 1 bulan karya
            $table->string('title', 200);
            $table->string('material', 200)->nullable();
            $table->string('kind', 10)->default('final'); // final | progress
            $table->string('file_path');
            $table->string('file_name', 200);
            $table->string('note', 1000)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['learning_group_id', 'month'], 'student_portfolios_group_month');
            $table->index(['student_id', 'month'], 'student_portfolios_student_month');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_portfolios');
        Schema::dropIfExists('student_scores');
    }
};
