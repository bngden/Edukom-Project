<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Laporan dikirim tentor (TN-07); Admin memeriksa. `snapshot` membekukan isi laporan saat dikirim.
        Schema::create('meeting_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained('meetings');
            $table->foreignId('tutor_id')->constrained('tutors');
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 20)->default('submitted'); // submitted | verified | needs_revision
            $table->json('snapshot');
            $table->dateTime('submitted_at', 6);
            $table->timestamps();

            $table->unique(['meeting_id', 'tutor_id', 'version'], 'meeting_reports_version_unique');
            $table->index(['status', 'submitted_at'], 'meeting_reports_status_index');
        });

        Schema::create('meeting_report_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_report_id')->unique()->constrained('meeting_reports');
            $table->foreignId('reviewer_id')->constrained('users');
            $table->string('decision', 20);
            $table->json('results');
            $table->text('note')->nullable();
            $table->unsignedInteger('report_version');
            $table->string('criteria_version', 40);
            $table->dateTime('reviewed_at', 6);
        });

        Schema::create('meeting_not_held', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained('meetings');
            $table->foreignId('tutor_id')->constrained('tutors');
            $table->string('category', 30);
            $table->text('reason');
            $table->foreignId('recorded_by')->constrained('users');
            $table->dateTime('recorded_at', 6);

            $table->unique(['meeting_id', 'tutor_id'], 'meeting_not_held_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meeting_not_held');
        Schema::dropIfExists('meeting_report_reviews');
        Schema::dropIfExists('meeting_reports');
    }
};
