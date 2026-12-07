<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AD-03: katalog program. Program dipilih langsung pada baris kesepakatan jadwal (AD-06); penetapan program
 * per sekolah dihapus (D10).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            // Kode unik; collation *_ci membuatnya tidak membedakan huruf besar/kecil (AC-ADM-03.1).
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            // Tingkat sasaran 1-6; minimum tidak boleh lebih besar dari maksimum (AC-ADM-03.1).
            $table->unsignedTinyInteger('min_grade');
            $table->unsignedTinyInteger('max_grade');
            $table->unsignedSmallInteger('planned_meetings');
            $table->boolean('is_active')->default(true);
            $table->dateTime('deactivated_at', 6)->nullable();
            $table->timestamps();

            $table->index(['is_active', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programs');
    }
};
