<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->text('late_reason')->nullable(); // diisi tentor (TN-14) pada sesi terlambat melebihi toleransi
            $table->text('status_note')->nullable();
            $table->string('decided_via', 10)->nullable(); // auto | admin
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at', 6)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('decided_by');
            $table->dropColumn(['late_reason', 'status_note', 'decided_via', 'decided_at']);
        });
    }
};
