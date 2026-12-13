<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curriculum_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools');
            $table->foreignId('program_id')->constrained('programs');
            $table->string('academic_year', 9);
            $table->unsignedInteger('version');
            $table->string('file_path');
            $table->string('original_name');
            $table->foreignId('uploaded_by')->constrained('users');
            $table->dateTime('uploaded_at', 6);
            $table->timestamps();

            $table->unique(['school_id', 'program_id', 'academic_year', 'version'], 'curriculum_attachments_version_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curriculum_attachments');
    }
};
