<?php

namespace App\Http\Controllers\Web\Lapangan;

use App\Domain\Inventory\DeviceProfiles;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pemindai QR mandiri (KR-05): kamera bila didukung, atau ketik kode aset; hasilnya membuka profil perangkat.
 */
class PindaiController extends Controller
{
    public function show(Request $request): View
    {
        return view('lapangan.pindai', ['p' => $request->user()->role->value]);
    }

    public function find(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:300']], [], ['code' => 'kode aset']);
        $device = DeviceProfiles::find($data['code']);

        if ($device === null) {
            return back()->withInput()->withErrors(['code' => 'Kode aset tidak ditemukan. Periksa label pada perangkat.']);
        }

        return to_route('perangkat.profil', $device->asset_code);
    }
}
