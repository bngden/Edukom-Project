<?php

use App\Domain\School\Regencies;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menyamakan penulisan kabupaten/kota sekolah ("Sleman" dan "Kab. Sleman" menjadi satu wilayah).
 * Tidak ada baris yang dihapus; hanya kolom regency yang dirapikan.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('schools')->select(['id', 'regency'])->orderBy('id')->each(function ($school) {
            $normalized = Regencies::normalize($school->regency);

            if ($normalized !== null && $normalized !== '' && $normalized !== $school->regency) {
                DB::table('schools')->where('id', $school->id)->update(['regency' => $normalized]);
            }
        });
    }

    public function down(): void
    {
        // Penulisan awal tidak disimpan; tidak ada yang perlu dikembalikan.
    }
};
