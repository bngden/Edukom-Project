<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_issue_reports', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            $table->foreignId('device_id')->constrained('devices');
            $table->foreignId('school_id')->nullable()->constrained('schools');
            $table->foreignId('reporter_id')->constrained('users');
            $table->string('reporter_role', 20);
            $table->foreignId('category_id')->constrained('device_reference_items');
            $table->text('description');
            $table->string('photo_path')->nullable();
            $table->string('status', 20)->default('submitted');
            // Status perangkat sebelum dilaporkan; dipulihkan saat laporan ditolak atau ditutup bukan kerusakan.
            $table->string('previous_device_status', 20);
            $table->dateTime('reported_at', 6);
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->dateTime('verified_at', 6)->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();

            $table->index(['status', 'reported_at']);
            $table->index(['device_id', 'status']);
        });

        Schema::create('repair_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            $table->foreignId('device_issue_report_id')->constrained('device_issue_reports');
            $table->foreignId('device_id')->constrained('devices');
            $table->string('status', 30)->default('open');
            $table->text('technician_note')->nullable();
            $table->dateTime('proposed_at', 6)->nullable();
            $table->dateTime('decided_at', 6)->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('device_issue_report_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_issue_report_id')->constrained('device_issue_reports');
            $table->string('event', 40);
            $table->string('device_status', 20)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->dateTime('occurred_at', 6);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_issue_report_events');
        Schema::dropIfExists('repair_tickets');
        Schema::dropIfExists('device_issue_reports');
    }
};
