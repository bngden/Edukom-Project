<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Penyelesaian perbaikan (TK-03): waktu penutupan dan lama penanganan yang disimpan saat tiket ditutup. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('repair_tickets', function (Blueprint $table) {
            $table->dateTime('closed_at', 6)->nullable()->after('finished_at');
            $table->unsignedInteger('handling_days')->nullable()->after('closed_at');
        });

        DB::statement("update repair_tickets set closed_at = updated_at where status = 'repaired'");
    }

    public function down(): void
    {
        Schema::table('repair_tickets', function (Blueprint $table) {
            $table->dropColumn(['closed_at', 'handling_days']);
        });
    }
};
