<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Access\UserAccounts;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreUserAccountRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * @group Akun Pengguna
 *
 * Admin mengelola akun Tentor, Kurir, dan Teknisi. Akun Admin dan Owner dikelola Owner. Akun tidak dihapus.
 */
class UserAccountController extends Controller
{
    /** Daftar akun (filter `role`, `status` = active|inactive|invited). */
    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => self::list($request->query('role'), $request->query('status'))->map(fn (User $u) => self::resource($u))->values()]);
    }

    /** Buat akun Kurir atau Teknisi dan kirim undangan aktivasi. */
    public function store(StoreUserAccountRequest $request): JsonResponse
    {
        return response()->json(['data' => self::resource(UserAccounts::create($request->validated()))], 201);
    }

    /** Nonaktifkan akun (sesi diakhiri; riwayat tetap tersimpan). */
    public function deactivate(User $user): JsonResponse
    {
        return response()->json(['data' => self::resource(UserAccounts::deactivate($user))]);
    }

    /** Aktifkan kembali akun. */
    public function reactivate(User $user): JsonResponse
    {
        return response()->json(['data' => self::resource(UserAccounts::reactivate($user))]);
    }

    /** Atur ulang kata sandi: sesi diakhiri dan tautan pembuatan kata sandi baru dikirim. */
    public function resetPassword(User $user): JsonResponse
    {
        return response()->json(['data' => self::resource(UserAccounts::resetPassword($user))]);
    }

    /** @return Collection<int, User> */
    public static function list(?string $role, ?string $status)
    {
        return User::query()->whereIn('role', array_map(fn ($r) => $r->value, UserAccounts::MANAGEABLE))
            ->when($role && Role::tryFrom($role), fn ($q) => $q->where('role', $role))
            ->orderBy('role')->orderBy('name')->get()
            ->when($status, fn ($c) => $c->filter(fn (User $u) => UserAccounts::status($u)['status'] === $status));
    }

    /** @return array<string, mixed> */
    public static function resource(User $u): array
    {
        $s = UserAccounts::status($u);

        return ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone, 'role' => $u->role->value, 'role_label' => $u->role->label(),
            'is_active' => $u->is_active, 'status' => $s['status'], 'status_label' => $s['label'], 'last_login_at' => $u->last_login_at?->toIso8601String()];
    }
}
