<?php

namespace App\Http\Controllers\Web;

use App\Domain\Inventory\DeviceProfiles;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman profil perangkat dari label QR: `/p/{kode aset}` (KR-05). Hanya untuk pengguna yang sudah masuk;
 * perangkat yang tidak ada atau di luar jangkauan peran dijawab 404 yang sama.
 */
class PerangkatController extends Controller
{
    public function show(Request $request, string $code): View
    {
        $device = DeviceProfiles::find($code);
        $level = $device ? DeviceProfiles::level($request->user(), $device) : null;
        abort_if($device === null || $level === null, 404);

        return view('perangkat.profil', DeviceProfiles::for($request->user(), $device, $level) + ['user' => $request->user()]);
    }
}
