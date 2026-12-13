<?php

namespace App\Domain\Tutor;

use App\Domain\Audit\Audit;
use App\Domain\Policy\PolicyParameters;
use App\Enums\Role;
use App\Enums\TutorStatus;
use App\Exceptions\ApiException;
use App\Mail\TutorInvitationMail;
use App\Models\Tutor;
use App\Models\TutorStatusChange;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

/**
 * Akun Tentor yang menyertai profil tentor (AC-AD-05.2, AC-AD-05.8).
 *
 * Akun dibuat tanpa kata sandi yang dapat dipakai; tentor membuat kata sandinya sendiri lewat tautan
 * undangan aktivasi (broker `invitations`). Surel dikirim setelah transaksi berhasil, dan kegagalan
 * kirim hanya dicatat di log agar penyimpanan tentor tetap berhasil.
 */
class TutorAccounts
{
    /**
     * Pastikan tentor punya tepat satu akun, dan nama serta surel akun sama dengan profil.
     * Dipanggil di dalam transaksi penyimpanan tentor. Mengembalikan true bila akun baru dibuat.
     */
    public static function ensureAccount(Tutor $tutor): bool
    {
        $user = $tutor->user_id ? User::query()->find($tutor->user_id) : null;

        if ($user !== null) {
            $user->forceFill(['name' => $tutor->name, 'email' => mb_strtolower($tutor->email)])->save();

            return false;
        }

        $user = User::query()->forceCreate([
            'name' => $tutor->name,
            'email' => mb_strtolower($tutor->email),
            'password' => Str::random(64),
            'role' => Role::Tentor,
            'is_active' => true,
        ]);

        $tutor->forceFill(['user_id' => $user->id])->save();

        Audit::record('tutor.account_created', $tutor, null, ['user_id' => $user->id, 'email' => $user->email]);

        return true;
    }

    /**
     * Buat tautan aktivasi baru (tautan lama tidak berlaku lagi) dan kirim ke surel tentor.
     */
    public static function sendInvitation(Tutor $tutor): void
    {
        if ($tutor->activated_at !== null) {
            throw ApiException::conflict('Akun tentor sudah aktif, undangan tidak perlu dikirim lagi.', [], 'ACCOUNT_ALREADY_ACTIVATED');
        }

        $user = User::query()->findOrFail($tutor->user_id);
        $token = self::broker()->createToken($user);

        $tutor->forceFill(['invited_at' => now()])->save();
        Audit::record('tutor.invitation_sent', $tutor, null, ['email' => $user->email]);

        $url = route('aktivasi', ['token' => $token, 'email' => $user->email]);

        DB::afterCommit(function () use ($user, $tutor, $url) {
            try {
                Mail::to($user->email, $user->name)->send(new TutorInvitationMail($tutor->name, $url));
            } catch (Throwable $e) {
                Log::error('tutor_invitation_failed', ['tutor_id' => $tutor->id, 'error' => $e->getMessage()]);
            }
        });
    }

    /**
     * Tentor membuat kata sandi pertama dari tautan undangan. Token hanya berlaku sekali.
     */
    public static function activate(string $email, string $token, string $password): User
    {
        return DB::transaction(function () use ($email, $token, $password) {
            $user = User::query()->where('email', mb_strtolower(trim($email)))->where('role', Role::Tentor)->first();
            $tutor = $user ? Tutor::query()->where('user_id', $user->id)->lockForUpdate()->first() : null;

            if ($tutor === null || ! self::broker()->tokenExists($user, $token)) {
                throw ApiException::validation('Tautan aktivasi tidak berlaku atau sudah dipakai.', [
                    'token' => ['Tautan aktivasi tidak berlaku atau sudah dipakai. Minta Admin mengirim ulang undangan.'],
                ]);
            }

            $user->forceFill(['password' => $password, 'failed_login_attempts' => 0, 'locked_until' => null])->save();
            self::broker()->deleteToken($user);

            if ($tutor->activated_at === null) {
                $tutor->forceFill(['activated_at' => now()])->save();
                Audit::record('tutor.account_activated', $tutor, null, ['activated_at' => $tutor->activated_at->toIso8601String()]);
            }

            return $user;
        });
    }

    /**
     * Tentor Nonaktif masih boleh masuk selama parameter `inactive_tutor_access_days` sejak tanggal
     * berlaku status Nonaktif (AC-AD-05.8). Akun Tentor tanpa profil tentor tidak dibatasi di sini.
     */
    public static function allowsLogin(User $user): bool
    {
        if ($user->role !== Role::Tentor) {
            return true;
        }

        $tutor = Tutor::query()->where('user_id', $user->id)->with('statusChanges')->first();

        if ($tutor === null || $tutor->statusOn()->canBeAssigned()) {
            return true;
        }

        /** @var TutorStatusChange $change */
        $change = $tutor->statusChanges
            ->filter(fn (TutorStatusChange $c) => $c->status === TutorStatus::Inactive && $c->effective_from->lte(today()))
            ->last();

        $days = (int) (app(PolicyParameters::class)->getOrNull('inactive_tutor_access_days') ?? 0);

        return today()->lt($change->effective_from->addDays($days));
    }

    /**
     * Tanggal berlaku status Nonaktif yang sedang berjalan, atau null bila tentor Aktif hari ini.
     * Dipakai membatasi akses tentor nonaktif ke Pertemuan sebelum tanggal ini (AC-TN-19.4).
     */
    public static function inactiveSince(Tutor $tutor): ?CarbonImmutable
    {
        $tutor->loadMissing('statusChanges');

        if ($tutor->statusOn()->canBeAssigned()) {
            return null;
        }

        return $tutor->statusChanges
            ->filter(fn (TutorStatusChange $c) => $c->status === TutorStatus::Inactive && $c->effective_from->lte(today()))
            ->last()
            ?->effective_from;
    }

    /**
     * Status akun untuk ditampilkan ke Admin.
     *
     * @return array{status: string, label: string, tone: string}
     */
    public static function status(Tutor $tutor): array
    {
        return match (true) {
            $tutor->user_id === null => ['status' => 'none', 'label' => 'Belum Ada Akun', 'tone' => 'neutral'],
            $tutor->activated_at !== null => ['status' => 'active', 'label' => 'Akun Aktif', 'tone' => 'success'],
            default => ['status' => 'invited', 'label' => 'Menunggu Aktivasi', 'tone' => 'warning'],
        };
    }

    private static function broker(): PasswordBroker
    {
        /** @var PasswordBroker */
        return Password::broker('invitations');
    }
}
