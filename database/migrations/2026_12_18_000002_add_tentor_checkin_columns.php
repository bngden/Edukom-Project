<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            // Presensi yang dikirim terlambat dari antrean offline memakai jam HP yang masuk akal; Admin memverifikasi (AC-TN-14).
            $table->boolean('check_in_offline')->default(false)->after('check_out_lng');
            $table->boolean('check_out_offline')->default(false)->after('check_in_offline');
            $table->unsignedTinyInteger('checkout_reminders')->default(0)->after('check_out_offline');
        });

        Schema::table('attendance_attempts', function (Blueprint $table) {
            $table->timestamp('received_at', 6)->nullable()->after('attempted_at');
            $table->boolean('offline')->default(false)->after('received_at');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', fn (Blueprint $t) => $t->dropColumn(['check_in_offline', 'check_out_offline', 'checkout_reminders']));
        Schema::table('attendance_attempts', fn (Blueprint $t) => $t->dropColumn(['received_at', 'offline']));
    }
};
