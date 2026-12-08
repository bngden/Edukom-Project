<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penjadwalan ulang dan pembatalan Pertemuan Terbit (AD-09). Pertemuan yang dijadwalkan ulang tetap Pertemuan yang
 * sama; tanggal dan jam lamanya disimpan di meeting_reschedules sebagai riwayat. Pembatalan menyimpan kategori,
 * uraian, dan hasil koordinasi dengan sekolah pada Pertemuannya. replaces_meeting_id adalah kerangka Pertemuan
 * pengganti (AC-AD-09.5) yang baru dipakai setelah presensi ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meeting_reschedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->date('old_date');
            $table->time('old_starts_at');
            $table->time('old_ends_at');
            $table->date('new_date');
            $table->time('new_starts_at');
            $table->time('new_ends_at');
            $table->text('reason')->nullable();
            $table->foreignId('rescheduled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('rescheduled_at', 6);
            $table->timestamps();

            $table->index(['meeting_id', 'rescheduled_at'], 'meeting_reschedules_meeting_index');
        });

        Schema::table('meetings', function (Blueprint $table) {
            $table->string('cancel_category', 24)->nullable()->after('status');
            $table->text('cancel_reason')->nullable()->after('cancel_category');
            $table->text('coordination_result')->nullable()->after('cancel_reason');
            $table->dateTime('cancelled_at', 6)->nullable()->after('coordination_result');
            $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
            $table->foreignId('replaces_meeting_id')->nullable()->after('cancelled_by')->constrained('meetings')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('replaces_meeting_id');
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn(['cancel_category', 'cancel_reason', 'coordination_result', 'cancelled_at']);
        });

        Schema::dropIfExists('meeting_reschedules');
    }
};
