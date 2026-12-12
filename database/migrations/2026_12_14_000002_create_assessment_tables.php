<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_activities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->foreignId('school_id')->constrained('schools');
            $table->foreignId('program_id')->constrained('programs');
            $table->string('kind', 12); // score | portfolio | both
            $table->date('date_from')->nullable();
            $table->date('date_to')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->dateTime('deactivated_at', 6)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'program_id', 'is_active'], 'assessment_activities_scope');
        });

        Schema::create('assessment_activity_meetings', function (Blueprint $table) {
            $table->foreignId('assessment_activity_id')->constrained('assessment_activities')->cascadeOnDelete();
            $table->foreignId('meeting_id')->constrained('meetings');
            $table->primary(['assessment_activity_id', 'meeting_id']);
        });

        // Diisi tentor (TN-07); di sini hanya dibaca untuk pencegahan hapus dan pemeriksaan kewajiban.
        Schema::create('assessment_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_activity_id')->constrained('assessment_activities');
            $table->foreignId('meeting_id')->constrained('meetings');
            $table->foreignId('student_id')->constrained('students');
            $table->unsignedSmallInteger('score')->nullable();
            $table->string('portfolio_path')->nullable();
            $table->timestamps();

            $table->unique(['assessment_activity_id', 'meeting_id', 'student_id'], 'assessment_entries_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_entries');
        Schema::dropIfExists('assessment_activity_meetings');
        Schema::dropIfExists('assessment_activities');
    }
};
