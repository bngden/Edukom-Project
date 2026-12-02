<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Admin\AdminOverview;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Beranda Admin
 */
class AdminOverviewController extends Controller
{
    /**
     * Ringkasan Beranda
     *
     * Blok yang datanya sudah tersedia: sekolah mitra, kerja sama aktif dan yang paling dekat berakhir, siswa
     * aktif hari ini, tentor aktif/nonaktif, penetapan program Siap/Belum Lengkap, periode penggajian bulan
     * berjalan, dan notifikasi belum dibaca. Blok modul yang belum aktif (jadwal, presensi, aset) tidak dikirim.
     */
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json(['data' => AdminOverview::for($request->user(), today())]);
    }
}
