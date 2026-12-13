<?php

namespace App\Domain\Access;

use App\Domain\Audit\Audit;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Mail\AccountInvitationMail;
use App\Models\User;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

/**
 * Akun pengguna yang dikelola Admin (AD-36): Kurir dan Teknisi dibuat di sini, Tentor menyertai profil tentor (AD-05),
 * akun Admin dan Owner dikelola Owner. Akun tidak pernah dihapus; hanya dinonaktifkan agar riwayat pekerjaannya utuh.
 */
class UserAccounts
{
    /** Peran yang dibuat dan dikelola Admin dari halaman Akun Pengguna. */
    public const CREATABLE = [Role::Kurir, Role::Teknisi];

    /** Peran yang boleh dinonaktifkan, diaktifkan, dan di-reset oleh Admin. */
    public const MANAGEABLE = [Role::Tentor, Role::Kurir, Role::Teknisi];

    /** @param array{name: string, email: string, phone?: string|null, role: string} $data */
    public static function create(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::query()->forceCreate([
                'name' => trim($data['name']),
                'email' => mb_strtolower(trim($data['email'])),
                'phone' => $data['phone'] ?? null,
                'password' => Str::random(64),
                'role' => Role::from($data['role']),
                'is_active' => true,
            ]);

            Audit::record('user.created', $user, null, ['Nama' => $user->name, 'Peran' => $user->role->label(), 'Surel' => $user->email]);
            self::invite($user);

            return $user;
        });
    }

    /** Kirim (ulang) undangan aktivasi; tautan lama tidak berlaku lagi. */
    public static function invite(User $user): void
    {
        $token = self::broker()->createToken($user);
        $user->forceFill(['invited_at' => now()])->save();
        Audit::record('user.invitation_sent', $user, null, ['Surel' => $user->email]);
        $url = route('aktivasi', ['token' => $token, 'email' => $user->email]);

        DB::afterCommit(function () use ($user, $url) {
            try {
                Mail::to($user->email, $user->name)->send(new AccountInvitationMail($user->name, $url));
            } catch (Throwable $e) {
                Log::error('account_invitation_failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);
            }
        });
    }

    public static function deactivate(User $user): User
    {
        self::guardManageable($user);

        if (! $user->is_active) {
            throw ApiException::conflict('Akun sudah nonaktif.', [], 'ACCOUNT_ALREADY_INACTIVE');
        }

        return DB::transaction(function () use ($user) {
            $user->forceFill(['is_active' => false])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->tokens()->delete();
            Audit::record('user.deactivated', $user, ['Status' => 'Aktif'], ['Status' => 'Nonaktif']);

            return $user;
        });
    }

    public static function reactivate(User $user): User
    {
        self::guardManageable($user);

        if ($user->is_active) {
            throw ApiException::conflict('Akun sudah aktif.', [], 'ACCOUNT_ALREADY_ACTIVE');
        }

        return DB::transaction(function () use ($user) {
            $user->forceFill(['is_active' => true, 'failed_login_attempts' => 0, 'locked_until' => null])->save();
            Audit::record('user.reactivated', $user, ['Status' => 'Nonaktif'], ['Status' => 'Aktif']);

            return $user;
        });
    }

    /** Atur ulang kata sandi: kata sandi lama dibuang, sesi diakhiri, tautan untuk membuat kata sandi baru dikirim. */
    public static function resetPassword(User $user): User
    {
        self::guardManageable($user);

        return DB::transaction(function () use ($user) {
            $user->forceFill(['password' => Str::random(64), 'failed_login_attempts' => 0, 'locked_until' => null, 'remember_token' => null])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->tokens()->delete();
            Audit::record('user.password_reset', $user, null, ['Surel' => $user->email]);
            self::invite($user);

            return $user;
        });
    }

    /** Pembuat kata sandi pertama atau baru dari tautan undangan untuk Kurir dan Teknisi. */
    public static function activate(string $email, string $token, string $password): ?User
    {
        return DB::transaction(function () use ($email, $token, $password) {
            $user = User::query()->where('email', mb_strtolower(trim($email)))->whereIn('role', [Role::Kurir, Role::Teknisi])->lockForUpdate()->first();

            if ($user === null || ! self::broker()->tokenExists($user, $token)) {
                return null;
            }

            $user->forceFill(['password' => $password, 'failed_login_attempts' => 0, 'locked_until' => null, 'activated_at' => $user->activated_at ?? now()])->save();
            self::broker()->deleteToken($user);
            Audit::record('user.activated', $user, null, ['Surel' => $user->email]);

            return $user;
        });
    }

    /** @return array{status: string, label: string, tone: string} */
    public static function status(User $user): array
    {
        return match (true) {
            ! $user->is_active => ['status' => 'inactive', 'label' => 'Nonaktif', 'tone' => 'neutral'],
            $user->role !== Role::Tentor && $user->activated_at === null && $user->last_login_at === null => ['status' => 'invited', 'label' => 'Menunggu Aktivasi', 'tone' => 'warning'],
            default => ['status' => 'active', 'label' => 'Aktif', 'tone' => 'success'],
        };
    }

    private static function guardManageable(User $user): void
    {
        if (! in_array($user->role, self::MANAGEABLE, true)) {
            throw ApiException::forbidden('Akun '.$user->role->label().' dikelola Owner.');
        }
    }

    private static function broker(): PasswordBroker
    {
        /** @var PasswordBroker */
        return Password::broker('invitations');
    }
}
