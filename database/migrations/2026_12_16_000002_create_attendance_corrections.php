<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->boolean('corrected')->default(false);
            $table->dateTime('corrected_check_out_at', 6)->nullable(); // data asli (check_out_at) tidak diubah
        });

        Schema::create('attendance_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained('meetings');
            $table->foreignId('tutor_id')->constrained('tutors');
            $table->foreignId('attendance_id')->nullable()->constrained('attendances');
            $table->string('kind', 20);
            $table->text('reason');
            $table->string('evidence_path')->nullable();
            $table->boolean('school_sheet_attached')->default(false); // lembar presensi fisik: bukti pendukung saja
            $table->text('extra_info')->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('decision_note')->nullable();
            $table->dateTime('corrected_check_out_at', 6)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at', 6)->nullable();
            $table->dateTime('submitted_at', 6);
            $table->timestamps();
            $table->index(['status', 'submitted_at']);
            $table->index(['meeting_id', 'tutor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_corrections');
        Schema::table('attendances', fn (Blueprint $t) => $t->dropColumn(['corrected', 'corrected_check_out_at']));
    }
};
