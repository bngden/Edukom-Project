<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * KR-04: laporan kendala dari Kurir. `client_token` membuat kirim ulang (sinyal putus) tidak menggandakan laporan;
 * `distribution_assignment_unit_id` mengaitkan laporan dengan unit penjemputan (dipakai TKR5).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('device_issue_reports', function (Blueprint $table) {
            $table->string('client_token', 64)->nullable()->unique()->after('decision_note');
            $table->dateTime('client_created_at', 6)->nullable()->after('client_token');
            $table->foreignId('distribution_assignment_unit_id')->nullable()->after('client_created_at')->constrained('distribution_assignment_units')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('device_issue_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('distribution_assignment_unit_id');
            $table->dropColumn(['client_token', 'client_created_at']);
        });
    }
};
