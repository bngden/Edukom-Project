<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu presensi per Pertemuan per tentor pelaksana. Diisi modul Tentor (TN-14); Admin hanya membaca dan memvalidasi.
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained('meetings');
            $table->foreignId('tutor_id')->constrained('tutors');
            $table->dateTime('check_in_at', 6)->nullable();
            $table->dateTime('check_out_at', 6)->nullable();
            $table->decimal('check_in_lat', 10, 7)->nullable();
            $table->decimal('check_in_lng', 10, 7)->nullable();
            $table->decimal('check_out_lat', 10, 7)->nullable();
            $table->decimal('check_out_lng', 10, 7)->nullable();
            $table->boolean('off_schedule')->default(false);
            $table->string('status', 24)->default('pending');
            $table->timestamps();
            $table->unique(['meeting_id', 'tutor_id']);
            $table->index(['status', 'check_in_at']);
        });

        Schema::create('attendance_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained('meetings');
            $table->foreignId('tutor_id')->constrained('tutors');
            $table->string('type', 8); // in | out
            $table->dateTime('attempted_at', 6);
            $table->boolean('accepted');
            $table->string('reject_reason', 120)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('accuracy_meters')->nullable();
            $table->unsignedInteger('distance_meters')->nullable();
            $table->timestamps();
            $table->index(['meeting_id', 'tutor_id', 'attempted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_attempts');
        Schema::dropIfExists('attendances');
    }
};
