<?php

namespace App\Domain\Tutor;

use App\Domain\Audit\Audit;
use App\Domain\FollowUp\FollowUps;
use App\Domain\Replacement\SubstituteRequests;
use App\Enums\FollowUpCause;
use App\Enums\TutorInactiveReason;
use App\Enums\TutorStatus;
use App\Exceptions\ApiException;
use App\Models\Meeting;
use App\Models\Tutor;
use App\Models\TutorStatusChange;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Aksi Admin atas profil dan status keaktifan tentor (AD-05).
 */
class Tutors
{
    private const AUDITED = ['code', 'name', 'phone', 'email', 'address', 'latitude', 'longitude'];

    /** Rekening dicatat terpisah agar nomornya tidak ikut tersimpan di riwayat perubahan. */
    private const BANK = ['bank_name', 'bank_account_number', 'bank_account_holder'];

    /**
     * @param  array<string, mixed>  $data
     */
    public static function create(array $data): Tutor
    {
        return DB::transaction(function () use ($data) {
            $tutor = Tutor::query()->forceCreate($data);

            Audit::record('tutor.created', $tutor, null, $tutor->only(self::AUDITED));

            // Satu akun Tentor + undangan aktivasi (AC-AD-05.2).
            TutorAccounts::ensureAccount($tutor);
            TutorAccounts::sendInvitation($tutor);

            if (self::hasBankData($data)) {
                self::recordBankChange($tutor, null);
            }

            return $tutor;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function update(Tutor $tutor, array $data): Tutor
    {
        return DB::transaction(function () use ($tutor, $data) {
            $bankBefore = $tutor->only(self::BANK);
            $before = $tutor->only(array_diff(array_keys($data), self::BANK));

            $tutor->update($data);
            $tutor->refresh();

            $after = $tutor->only(array_keys($before));

            if ($before != $after) {
                Audit::record('tutor.updated', $tutor, $before, $after);
            }

            // Simpan ulang tidak membuat akun kedua; nama dan surel akun ikut disamakan. Tentor lama
            // yang belum punya akun langsung dibuatkan akun dan undangan.
            if (TutorAccounts::ensureAccount($tutor)) {
                TutorAccounts::sendInvitation($tutor);
            }

            // Nomor rekening tidak dimasukkan ke before/after: hanya dicatat bahwa datanya berubah.
            if (array_intersect_key($data, array_flip(self::BANK)) !== [] && $bankBefore != $tutor->only(self::BANK)) {
                self::recordBankChange($tutor, $bankBefore['bank_name'] ?? null);
            }

            return $tutor;
        });
    }

    /**
     * Catat perubahan status keaktifan (AC-ADM-05.4, 05.5). Tanggal berlaku boleh mundur;
     * dua perubahan dengan tanggal berlaku sama untuk tentor yang sama ditolak.
     *
     * @param  array{status: string, effective_from: string, reason_code?: string|null, reason_note?: string|null, return_on?: string|null}  $data
     */
    public static function changeStatus(Tutor $tutor, array $data): TutorStatusChange
    {
        return DB::transaction(function () use ($tutor, $data) {
            $tutor = $tutor->newQuery()->lockForUpdate()->findOrFail($tutor->id);
            $status = TutorStatus::from($data['status']);
            // Status Aktif dikirim tanpa alasan, jadi kuncinya bisa tidak ada sama sekali.
            $reason = blank($data['reason_code'] ?? null) ? null : TutorInactiveReason::from($data['reason_code']);

            self::assertStatusPayload($status, $reason, $data);

            $duplicate = $tutor->statusChanges()
                ->where('effective_from', $data['effective_from'])
                ->exists();

            if ($duplicate) {
                throw ApiException::conflict(
                    'Sudah ada perubahan status untuk tentor ini dengan tanggal berlaku yang sama.',
                    ['effective_from' => ['Pilih tanggal berlaku yang berbeda.']],
                    'STATUS_CHANGE_EXISTS',
                );
            }

            $change = TutorStatusChange::query()->forceCreate([
                'tutor_id' => $tutor->id,
                'status' => $status,
                'effective_from' => $data['effective_from'],
                'reason_code' => $reason,
                'reason_note' => $data['reason_note'] ?? null,
                'return_on' => $status === TutorStatus::Inactive ? ($data['return_on'] ?? null) : null,
                'created_by' => auth()->id(),
            ]);

            Audit::record('tutor.status_changed', $tutor, null, [
                'status' => $status->value,
                'effective_from' => $change->effective_from->toDateString(),
                'reason_code' => $reason?->value,
                'return_on' => $change->return_on?->toDateString(),
            ], $data['reason_note'] ?? $reason?->label());

            FollowUps::reviewMeetings(
                Meeting::query()->whereHas('tutors', fn ($q) => $q->where('tutor_id', $tutor->id)),
                FollowUpCause::TutorStatus,
                ['type' => 'tutor', 'id' => $tutor->id, 'label' => $tutor->name],
            );

            SubstituteRequests::syncInactiveCases();

            return $change;
        });
    }

    /**
     * Kirim ulang undangan aktivasi; tautan sebelumnya tidak berlaku lagi.
     */
    public static function resendInvitation(Tutor $tutor): Tutor
    {
        return DB::transaction(function () use ($tutor) {
            $tutor = $tutor->newQuery()->lockForUpdate()->findOrFail($tutor->id);
            TutorAccounts::ensureAccount($tutor);
            TutorAccounts::sendInvitation($tutor);

            return $tutor;
        });
    }

    /**
     * Tentor yang sudah dipakai tidak dapat dihapus (pola T1.4). Akun Tentor yang belum
     * diaktifkan ikut dihapus; tentor yang akunnya sudah aktif tidak dapat dihapus.
     */
    public static function delete(Tutor $tutor): void
    {
        DB::transaction(function () use ($tutor) {
            $tutor = $tutor->newQuery()->lockForUpdate()->findOrFail($tutor->id);

            if (! self::canDelete($tutor)) {
                throw ApiException::conflict(
                    'Tentor sudah memiliki riwayat dan tidak dapat dihapus; catat status nonaktif.',
                    [],
                    'REFERENCE_IN_USE',
                );
            }

            Audit::record('tutor.deleted', $tutor, $tutor->only(self::AUDITED), null);
            $userId = $tutor->user_id;
            $tutor->delete();

            if ($userId !== null) {
                User::query()->whereKey($userId)->delete();
            }
        });
    }

    /**
     * Tentor tanpa riwayat status dan belum dipakai modul lain boleh dihapus. Dipakai juga halaman detail.
     */
    public static function canDelete(Tutor $tutor): bool
    {
        return $tutor->activated_at === null && ! $tutor->statusChanges()->exists() && ! $tutor->isUsed();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function assertStatusPayload(TutorStatus $status, ?TutorInactiveReason $reason, array $data): void
    {
        if ($status === TutorStatus::Inactive && $reason === null) {
            throw ApiException::validation('Status nonaktif wajib menyertakan alasan.', [
                'reason_code' => ['Pilih alasan nonaktif.'],
            ]);
        }

        if ($reason?->requiresReturnDate() && blank($data['return_on'] ?? null)) {
            throw ApiException::validation('Alasan cuti wajib menyertakan tanggal kembali.', [
                'return_on' => ['Isi tanggal kembali.'],
            ]);
        }

        if ($reason?->requiresNote() && blank($data['reason_note'] ?? null)) {
            throw ApiException::validation('Alasan lainnya wajib menyertakan keterangan.', [
                'reason_note' => ['Isi keterangan alasan.'],
            ]);
        }

        if (filled($data['return_on'] ?? null) && $data['return_on'] <= $data['effective_from']) {
            throw ApiException::validation('Tanggal kembali harus setelah tanggal berlaku.', [
                'return_on' => ['Tanggal kembali harus setelah tanggal berlaku.'],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function hasBankData(array $data): bool
    {
        return filled($data['bank_account_number'] ?? null);
    }

    private static function recordBankChange(Tutor $tutor, ?string $beforeBank): void
    {
        // Nomor rekening tidak disimpan di riwayat; hanya nama bank dan penanda bahwa data diisi.
        Audit::record(
            'tutor.bank_account_changed',
            $tutor,
            ['bank_name' => $beforeBank],
            ['bank_name' => $tutor->bank_name, 'bank_account_number' => '***'],
        );
    }
}
