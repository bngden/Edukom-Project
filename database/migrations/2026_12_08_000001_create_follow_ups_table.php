<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Daftar Tindak Lanjut Admin (AD-15). Butir Selesai tetap tersimpan sebagai riwayat; `open_key` hanya terisi selama
     * Terbuka agar penyebab yang sama tidak membuat butir ganda.
     */
    public function up(): void
    {
        Schema::create('follow_ups', function (Blueprint $table) {
            $table->id();
            $table->string('type', 40);
            $table->string('cause', 40);
            $table->string('status', 20)->default('open');
            $table->string('open_key', 120)->nullable()->unique();
            $table->foreignId('school_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('meeting_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('learning_group_id')->nullable()->constrained()->nullOnDelete();
            $table->date('meeting_date')->nullable();
            $table->string('source_type', 40)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('source_label')->nullable();
            $table->text('reason');
            $table->dateTime('raised_at', 6);
            $table->dateTime('resolved_at', 6)->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('resolved_automatically')->default(false);
            $table->text('resolution_note')->nullable();
            $table->timestamps();

            $table->index(['status', 'meeting_date']);
            $table->index(['type', 'status']);
            $table->index(['school_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_ups');
    }
};
