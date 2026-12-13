<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meeting_report_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tutor_id')->constrained()->cascadeOnDelete();
            $table->json('content');
            $table->timestamp('saved_at');
            $table->timestamps();
            $table->unique(['meeting_id', 'tutor_id']);
        });

        Schema::table('meeting_reports', function (Blueprint $table) {
            // Dipisahkan dari snapshot agar mudah dihitung (Terlaksana pada target program, penanda Terlambat/Tanpa Presensi).
            $table->string('result', 12)->nullable()->after('status');
            $table->boolean('is_late')->default(false)->after('result');
            $table->boolean('no_attendance')->default(false)->after('is_late');
        });
    }

    public function down(): void
    {
        Schema::table('meeting_reports', fn (Blueprint $t) => $t->dropColumn(['result', 'is_late', 'no_attendance']));
        Schema::dropIfExists('meeting_report_drafts');
    }
};
