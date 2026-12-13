<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengajuan izin tentor (dibuat Tentor, TN-09); Admin meninjau di AD-16.
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained('tutors');
            $table->string('kind', 10); // planned | urgent
            $table->text('reason');
            $table->string('attachment_path')->nullable();
            $table->string('status', 12)->default('pending'); // pending | approved | rejected | withdrawn | cancelled
            $table->foreignId('rejection_reason_id')->nullable()->constrained('leave_rejection_reasons');
            $table->text('decision_note')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at', 6)->nullable();
            $table->dateTime('submitted_at', 6);
            $table->timestamps();

            $table->index(['status', 'submitted_at'], 'leave_requests_status_index');
        });

        // Kasus Penggantian: satu per Pertemuan per tentor asal (dari izin atau tentor nonaktif).
        Schema::create('replacement_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained('meetings');
            $table->foreignId('original_tutor_id')->constrained('tutors');
            $table->string('cause', 16); // leave | tutor_inactive
            $table->foreignId('leave_request_id')->nullable()->constrained('leave_requests');
            $table->boolean('is_urgent')->default(false);
            $table->string('status', 24)->default('waiting_substitute');
            $table->foreignId('candidate_tutor_id')->nullable()->constrained('tutors');
            $table->string('replacement_kind', 12)->nullable(); // temporary | permanent
            $table->boolean('is_direct')->default(false);
            $table->text('willingness_note')->nullable();
            $table->boolean('is_correction')->default(false);
            $table->text('correction_reason')->nullable();
            $table->foreignId('rejection_reason_id')->nullable()->constrained('leave_rejection_reasons');
            $table->text('decision_note')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at', 6)->nullable();
            $table->dateTime('reminded_at', 6)->nullable();
            $table->timestamps();

            $table->index(['status', 'meeting_id'], 'replacement_cases_status_index');
            $table->index(['meeting_id', 'original_tutor_id'], 'replacement_cases_meeting_tutor_index');
        });

        // Permintaan Kesediaan: satu permintaan ke satu calon untuk banyak kasus (AD-17).
        Schema::create('substitute_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_tutor_id')->constrained('tutors');
            $table->foreignId('original_tutor_id')->constrained('tutors');
            $table->string('status', 16)->default('waiting_response'); // waiting_response | answered | expired | cancelled
            $table->dateTime('expires_at', 6);
            $table->dateTime('responded_at', 6)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('substitute_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('substitute_request_id')->constrained('substitute_requests');
            $table->foreignId('replacement_case_id')->constrained('replacement_cases');
            $table->string('status', 16)->default('waiting_response'); // waiting_response | accepted | declined | expired | cancelled | admin_rejected
            $table->foreignId('rejection_reason_id')->nullable()->constrained('leave_rejection_reasons');
            $table->text('note')->nullable();
            $table->dateTime('responded_at', 6)->nullable();
            $table->timestamps();

            $table->unique(['substitute_request_id', 'replacement_case_id'], 'substitute_items_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('substitute_request_items');
        Schema::dropIfExists('substitute_requests');
        Schema::dropIfExists('replacement_cases');
        Schema::dropIfExists('leave_requests');
    }
};
