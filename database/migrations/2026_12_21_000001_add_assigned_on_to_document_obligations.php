<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tanggal penugasan tentor pada sekolah dan periode itu. Tenggat dokumen dihitung dari tanggal ini bila
 * lebih akhir dari awal periode, agar tentor yang baru ditugaskan tidak langsung terlambat (AD-11).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_obligations', function (Blueprint $table) {
            $table->date('assigned_on')->nullable()->after('due_date');
        });
    }

    public function down(): void
    {
        Schema::table('document_obligations', function (Blueprint $table) {
            $table->dropColumn('assigned_on');
        });
    }
};
