<?php

namespace App\Http\Controllers\Web\Lapangan;

use App\Domain\Access\Profiles;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Akun, profil, dan notifikasi peran lapangan (KR-06, TK-04). Satu controller untuk Kurir dan Teknisi;
 * awalan rute diambil dari peran pengguna (`kurir.*`, `teknisi.*`).
 */
class AkunController extends Controller
{
    public function show(Request $request): View
    {
        return view('lapangan.akun', ['user' => $request->user(), 'p' => $request->user()->role->value]);
    }

    /** Pengguna hanya mengubah nomor kontaknya; nama dan surel diubah Admin. */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
        ], [], ['phone' => 'kontak']);

        Profiles::update($request->user(), ['name' => $request->user()->name, 'phone' => $data['phone']]);

        return to_route($request->user()->role->value.'.akun')->with('status', 'Kontak tersimpan.');
    }

    public function notifications(Request $request): View
    {
        $status = in_array($request->query('status'), ['unread', 'read'], true) ? $request->query('status') : null;
        $user = $request->user();

        return view('lapangan.notifikasi', [
            'p' => $user->role->value,
            'status' => $status,
            'notifications' => $user->notifications()->when($status === 'unread', fn ($q) => $q->unread())->when($status === 'read', fn ($q) => $q->read())->latest()->paginate(20)->withQueryString(),
            'unread' => $user->unreadNotifications()->count(),
        ]);
    }
}
