<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kesiapan operasional (AD-10): koreksi status kesiapan per Pertemuan (riwayat, tidak menimpa status otomatis) dan
     * kendala nonperangkat beserta perkembangannya. Tidak ada yang dihapus.
     */
    public function up(): void
    {
        Schema::create('meeting_readiness_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('automatic_status', 20);
            $table->text('reason');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('created_at', 6);

            $table->index(['meeting_id', 'id']);
        });

        Schema::create('non_device_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('category', 20);
            $table->text('description');
            $table->string('party');
            $table->text('action')->nullable();
            $table->text('final_action')->nullable();
            $table->string('status', 20)->default('open');
            $table->dateTime('resolved_at', 6)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'school_id']);
        });

        Schema::create('non_device_issue_meetings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('non_device_issue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meeting_id')->constrained()->cascadeOnDelete();

            $table->unique(['non_device_issue_id', 'meeting_id'], 'ndi_meeting_unique');
        });

        Schema::create('non_device_issue_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('non_device_issue_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('created_at', 6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('non_device_issue_updates');
        Schema::dropIfExists('non_device_issue_meetings');
        Schema::dropIfExists('non_device_issues');
        Schema::dropIfExists('meeting_readiness_corrections');
    }
};
