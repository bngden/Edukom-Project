<?php

namespace App\Http\Controllers\Web\Tentor;

use App\Domain\Tutor\CurrentTutor;
use App\Domain\Tutor\TutorProfiles;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateTutorContactRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Akun, profil, dan notifikasi Tentor (TN-19).
 */
class AkunController extends Controller
{
    public function show(Request $request): View
    {
        return view('tentor.akun', ['tutor' => CurrentTutor::for($request->user())]);
    }

    public function update(UpdateTutorContactRequest $request): RedirectResponse
    {
        TutorProfiles::updateContact(CurrentTutor::for($request->user()), $request->user(), $request->safe()->only(['phone', 'email']));

        return to_route('tentor.akun')->with('status', 'Kontak tersimpan.');
    }

    public function notifications(Request $request): View
    {
        $status = in_array($request->query('status'), ['unread', 'read'], true) ? $request->query('status') : null;
        $user = $request->user();

        return view('tentor.notifikasi', [
            'status' => $status,
            'notifications' => $user->notifications()->when($status === 'unread', fn ($q) => $q->unread())->when($status === 'read', fn ($q) => $q->read())->latest()->paginate(20)->withQueryString(),
            'unread' => $user->unreadNotifications()->count(),
        ]);
    }
}
