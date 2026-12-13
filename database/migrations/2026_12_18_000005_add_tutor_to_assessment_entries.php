<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_entries', function (Blueprint $table) {
            $table->foreignId('tutor_id')->nullable()->after('student_id')->constrained('tutors');
            $table->string('note', 1000)->nullable()->after('portfolio_path');
            $table->string('portfolio_name')->nullable()->after('portfolio_path');
            $table->unique(['assessment_activity_id', 'meeting_id', 'student_id', 'tutor_id'], 'assessment_entries_per_tutor');
        });
        Schema::table('assessment_entries', fn (Blueprint $t) => $t->dropUnique('assessment_entries_unique'));

        Schema::create('assessment_entry_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_entry_id')->constrained('assessment_entries');
            $table->json('before')->nullable();
            $table->json('after');
            $table->string('reason', 500)->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users');
            $table->timestamp('changed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_entry_changes');
    }
};
