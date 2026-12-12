<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distribution_assignments', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            $table->string('kind', 20);
            $table->string('status', 20)->default('assigned');
            $table->foreignId('school_id')->constrained('schools');
            $table->foreignId('courier_id')->constrained('users');
            $table->dateTime('scheduled_at', 6);
            // Rentang waktu pemakaian = dari mulai Pertemuan paling awal sampai selesai Pertemuan paling akhir.
            $table->dateTime('window_starts_at', 6)->nullable();
            $table->dateTime('window_ends_at', 6)->nullable();
            $table->text('note')->nullable();
            // Laporan kendala perangkat asal (AD-33); belum ada tabelnya, jadi tanpa kunci asing.
            $table->unsignedBigInteger('source_issue_id')->nullable()->index();
            $table->dateTime('started_at', 6)->nullable();
            $table->dateTime('completed_at', 6)->nullable();
            $table->dateTime('cancelled_at', 6)->nullable();
            $table->text('cancel_reason')->nullable();
            // Jadwal Pertemuan terkait berubah dan menunggu keputusan Admin (AC-AD-31.8).
            $table->dateTime('schedule_changed_at', 6)->nullable();
            $table->text('schedule_change_note')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index(['status', 'scheduled_at']);
            $table->index(['courier_id', 'status']);
        });

        Schema::create('distribution_assignment_meetings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('distribution_assignment_id');
            $table->foreign('distribution_assignment_id', 'dam_assignment_fk')->references('id')->on('distribution_assignments')->cascadeOnDelete();
            $table->foreignId('meeting_id')->constrained('meetings');
            $table->unique(['distribution_assignment_id', 'meeting_id'], 'dist_assign_meeting_unique');
            $table->index('meeting_id');
        });

        Schema::create('distribution_assignment_units', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('distribution_assignment_id');
            $table->foreign('distribution_assignment_id', 'dau_assignment_fk')->references('id')->on('distribution_assignments')->cascadeOnDelete();
            $table->foreignId('device_id')->constrained('devices');
            $table->string('status', 20)->default('pending');
            $table->dateTime('scanned_at', 6)->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('location_ok')->nullable();
            $table->text('check_note')->nullable();
            $table->dateTime('not_found_at', 6)->nullable();
            $table->dateTime('lost_confirmed_at', 6)->nullable();
            $table->text('lost_reason')->nullable();
            $table->dateTime('removed_at', 6)->nullable();
            $table->timestamps();

            $table->unique(['distribution_assignment_id', 'device_id'], 'dist_assign_device_unique');
            $table->index(['device_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distribution_assignment_units');
        Schema::dropIfExists('distribution_assignment_meetings');
        Schema::dropIfExists('distribution_assignments');
    }
};
