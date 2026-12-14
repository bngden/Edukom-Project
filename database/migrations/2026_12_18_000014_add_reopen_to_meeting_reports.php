<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pembukaan kembali laporan terverifikasi oleh Owner (OW-06): versi baru Perlu Perbaikan menunjuk versi asalnya.
        Schema::table('meeting_reports', function (Blueprint $table) {
            $table->foreignId('reopened_from_id')->nullable()->after('snapshot')->constrained('meeting_reports');
            $table->foreignId('reopened_by')->nullable()->after('reopened_from_id')->constrained('users');
            $table->dateTime('reopened_at', 6)->nullable()->after('reopened_by');
            $table->text('reopen_reason')->nullable()->after('reopened_at');
        });
    }

    public function down(): void
    {
        Schema::table('meeting_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reopened_from_id');
            $table->dropConstrainedForeignId('reopened_by');
            $table->dropColumn(['reopened_at', 'reopen_reason']);
        });
    }
};
