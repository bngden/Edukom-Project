<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procurement_requests', function (Blueprint $table) {
            $table->id();
            // Nomor pengajuan dibuat setelah dikirim (AC-AD-29.1), mis. PGD-000012.
            $table->string('number', 20)->nullable()->unique();
            $table->string('status', 20)->default('submitted');
            $table->text('note')->nullable();
            // Pengajuan baru hasil salinan dari pengajuan yang ditolak (AC-AD-29.4).
            $table->foreignId('copied_from_id')->nullable()->constrained('procurement_requests');
            $table->foreignId('submitted_by')->constrained('users');
            $table->dateTime('submitted_at', 6);
            $table->dateTime('cancelled_at', 6)->nullable();
            // Diisi modul Owner (OW-09): keputusan, jumlah disetujui, spesifikasi akhir, anggaran.
            $table->dateTime('decided_at', 6)->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();

            $table->index(['status', 'submitted_at']);
        });

        Schema::create('procurement_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_request_id')->constrained('procurement_requests')->cascadeOnDelete();
            $table->foreignId('device_type_id')->constrained('device_reference_items');
            $table->unsignedInteger('quantity');
            $table->text('reason');
            $table->unsignedInteger('approved_quantity')->nullable();
            $table->timestamps();

            $table->index('device_type_id');
        });

        Schema::create('procurement_request_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_request_id')->constrained('procurement_requests')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procurement_request_attachments');
        Schema::dropIfExists('procurement_request_items');
        Schema::dropIfExists('procurement_requests');
    }
};
