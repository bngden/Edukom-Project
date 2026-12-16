<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Waktu perangkat Rusak/Perbaikan tiba di kantor setelah dijemput Kurir (KR-03); dipakai Teknisi (TK-01.3, TK-02.3).
     */
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dateTime('arrived_at_office_at', 6)->nullable()->after('deactivated_at');
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn('arrived_at_office_at');
        });
    }
};
