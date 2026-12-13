<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Access\Profiles;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Profil dan notifikasi Admin (AD-40).
 */
class AkunSayaController extends Controller
{
    public function profile(Request $request): View
    {
        return view('admin.profil', ['user' => $request->user()]);
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        Profiles::update($request->user(), $request->validated());

        return to_route('admin.profil')->with('status', 'Profil tersimpan.');
    }

    public function notifications(Request $request): View
    {
        $status = in_array($request->query('status'), ['unread', 'read'], true) ? $request->query('status') : null;

        return view('admin.notifikasi', [
            'status' => $status,
            'notifications' => $request->user()->notifications()->when($status === 'unread', fn ($q) => $q->unread())->when($status === 'read', fn ($q) => $q->read())->latest()->paginate(20)->withQueryString(),
            'unread' => $request->user()->unreadNotifications()->count(),
        ]);
    }
}
