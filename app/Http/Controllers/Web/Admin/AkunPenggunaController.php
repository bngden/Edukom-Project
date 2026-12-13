<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Access\UserAccounts;
use App\Domain\Audit\AuditLogQuery;
use App\Http\Controllers\Api\V1\UserAccountController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AuditLogIndexRequest;
use App\Http\Requests\Api\V1\StoreUserAccountRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Akun Pengguna (AD-36) dan Riwayat Perubahan operasional (AD-39) di bawah Pengaturan.
 */
class AkunPenggunaController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.akun-pengguna', [
            'users' => UserAccountController::list($request->query('peran'), $request->query('status')),
            'creatable' => UserAccounts::CREATABLE, 'role' => $request->query('peran'), 'status' => $request->query('status'),
        ]);
    }

    public function store(StoreUserAccountRequest $request): RedirectResponse
    {
        $user = UserAccounts::create($request->validated());

        return to_route('admin.pengaturan.akun')->with('status', "Akun {$user->role->label()} \"{$user->name}\" dibuat. Undangan aktivasi dikirim ke {$user->email}.");
    }

    public function deactivate(User $user): RedirectResponse
    {
        UserAccounts::deactivate($user);

        return back()->with('status', "Akun \"{$user->name}\" dinonaktifkan.");
    }

    public function reactivate(User $user): RedirectResponse
    {
        UserAccounts::reactivate($user);

        return back()->with('status', "Akun \"{$user->name}\" diaktifkan kembali.");
    }

    public function resetPassword(User $user): RedirectResponse
    {
        UserAccounts::resetPassword($user);

        return back()->with('status', "Kata sandi \"{$user->name}\" diatur ulang. Tautan pembuatan kata sandi baru dikirim ke {$user->email}.");
    }

    public function history(AuditLogIndexRequest $request): View
    {
        $filters = $request->validated();

        return view('admin.riwayat', ['filters' => $filters, 'logs' => AuditLogQuery::paginate($filters, 25, $request->user())->withQueryString()]);
    }
}
