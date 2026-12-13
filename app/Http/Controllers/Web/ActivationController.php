<?php

namespace App\Http\Controllers\Web;

use App\Domain\Access\UserAccounts;
use App\Domain\Tutor\TutorAccounts;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\ActivateAccountRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman publik dari tautan undangan: tentor membuat kata sandi pertama (AC-AD-05.2).
 */
class ActivationController extends Controller
{
    public function create(Request $request, string $token): View
    {
        return view('auth.aktivasi', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function store(ActivateAccountRequest $request): RedirectResponse
    {
        try {
            if (UserAccounts::activate($request->validated('email'), $request->validated('token'), $request->validated('password')) === null) {
                TutorAccounts::activate($request->validated('email'), $request->validated('token'), $request->validated('password'));
            }
        } catch (ApiException $e) {
            return back()->withErrors(['token' => $e->getMessage()]);
        }

        return to_route('login')->with('status', 'Akun aktif. Silakan masuk dengan kata sandi baru Anda.')->withInput(['email' => $request->validated('email')]);
    }
}
