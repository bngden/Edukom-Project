<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 80);
            $table->string('period', 10); // yearly | semester
            $table->string('scope', 10); // school | program
            $table->unsignedSmallInteger('due_days')->default(30); // hari sejak awal periode
            $table->json('criteria');
            $table->json('accepted_extensions');
            $table->boolean('is_bonus_requirement')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('document_obligations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_type_id')->constrained('document_types');
            $table->foreignId('tutor_id')->constrained('tutors');
            $table->foreignId('school_id')->constrained('schools');
            $table->foreignId('program_id')->nullable()->constrained('programs');
            $table->string('scope_key', 40);
            $table->char('academic_year', 9);
            $table->string('semester', 10)->nullable(); // null untuk dokumen tahunan
            $table->date('due_date');
            $table->string('status', 12)->default('active');
            $table->text('cancel_reason')->nullable();
            $table->dateTime('cancelled_at', 6)->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['document_type_id', 'tutor_id', 'scope_key', 'academic_year', 'semester'], 'document_obligations_unique');
            $table->index(['school_id', 'academic_year', 'semester'], 'document_obligations_school_period');
        });

        // Unggahan tentor (TN-05) dan verifikasi Admin (AD-12) memakai tabel ini; di sini hanya dibaca untuk kelengkapan.
        Schema::create('document_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_obligation_id')->constrained('document_obligations');
            $table->unsignedInteger('version')->default(1);
            $table->string('file_path');
            $table->string('original_name');
            $table->string('status', 12)->default('submitted'); // submitted | verified | rejected
            $table->text('review_note')->nullable();
            $table->dateTime('submitted_at', 6);
            $table->dateTime('reviewed_at', 6)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['document_obligation_id', 'version'], 'document_submissions_version_unique');
            $table->index(['document_obligation_id', 'status'], 'document_submissions_obligation_status');
        });

        Schema::create('document_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_submission_id')->unique()->constrained('document_submissions');
            $table->foreignId('reviewer_id')->constrained('users');
            $table->string('decision', 20); // verified | needs_revision
            $table->json('results'); // [{criterion, met}]
            $table->text('note')->nullable();
            $table->unsignedInteger('submission_version');
            $table->string('criteria_version', 40); // sidik jari kriteria yang dipakai
            $table->dateTime('reviewed_at', 6);
        });

        Schema::create('administration_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained('tutors');
            $table->foreignId('school_id')->constrained('schools');
            $table->char('academic_year', 9);
            $table->string('semester', 10);
            $table->string('status', 12); // complete | incomplete
            $table->text('reason');
            $table->boolean('is_adjustment')->default(false); // dikoreksi setelah periode berakhir
            $table->foreignId('corrected_by')->constrained('users');
            $table->dateTime('corrected_at', 6);

            $table->index(['tutor_id', 'school_id', 'academic_year', 'semester'], 'administration_corrections_scope');
        });

        $now = now();
        $types = [
            ['calendar', 'Kalender Akademik', 'yearly', 'school', 30, ['Sesuai kalender sekolah mitra', 'Tahun ajaran benar'], ['pdf', 'jpg', 'png'], false],
            ['prota', 'PROTA', 'yearly', 'program', 30, ['Mencakup seluruh program yang diampu', 'Pembagian per semester benar'], ['pdf', 'docx'], true],
            ['time_allocation', 'Alokasi Waktu', 'semester', 'program', 30, ['Jumlah pertemuan sesuai jadwal'], ['pdf', 'docx', 'xlsx'], false],
            ['prosem', 'PROSEM', 'semester', 'program', 30, ['Materi per pertemuan terisi'], ['pdf', 'docx', 'xlsx'], true],
            ['syllabus', 'Silabus', 'semester', 'program', 30, ['Kompetensi dan indikator terisi'], ['pdf', 'docx'], true],
            ['module', 'Modul Pembelajaran', 'semester', 'program', 30, ['Sesuai silabus', 'Dapat dibuka'], ['pdf', 'docx', 'pptx'], true],
        ];
        foreach ($types as [$code, $name, $period, $scope, $due, $criteria, $ext, $bonus]) {
            DB::table('document_types')->insert([
                'code' => $code, 'name' => $name, 'period' => $period, 'scope' => $scope, 'due_days' => $due,
                'criteria' => json_encode($criteria), 'accepted_extensions' => json_encode($ext), 'is_bonus_requirement' => $bonus,
                'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('administration_corrections');
        Schema::dropIfExists('document_reviews');
        Schema::dropIfExists('document_submissions');
        Schema::dropIfExists('document_obligations');
        Schema::dropIfExists('document_types');
    }
};
