<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keputusan Owner atas pengajuan pengadaan (OW-09): hanya menambah kolom.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('procurement_requests', function (Blueprint $table) {
            $table->foreignId('decided_by')->nullable()->after('decided_at')->constrained('users');
            // Pengingat keputusan (AC-OW-09.6): satu kali per pengajuan.
            $table->dateTime('reminded_at', 6)->nullable()->after('decision_note');
        });

        Schema::table('procurement_request_items', function (Blueprint $table) {
            $table->text('specification')->nullable()->after('approved_quantity');
            // Rupiah, per item (AC-OW-09.3).
            $table->unsignedBigInteger('estimated_budget')->nullable()->after('specification');
        });

        Schema::table('devices', function (Blueprint $table) {
            // Pengajuan asal perangkat; dasar penghitungan penerimaan (AC-OW-09.5).
            $table->foreignId('procurement_request_item_id')->nullable()->constrained('procurement_request_items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('procurement_request_item_id');
        });
        Schema::table('procurement_request_items', function (Blueprint $table) {
            $table->dropColumn(['specification', 'estimated_budget']);
        });
        Schema::table('procurement_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('decided_by');
            $table->dropColumn('reminded_at');
        });
    }
};
