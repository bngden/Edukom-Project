<?php

namespace App\Enums;

/**
 * Jenis perubahan keikutsertaan siswa (AC-ADM-02.13, 02.17).
 */
enum EnrollmentChangeType: string
{
    case ClassTransfer = 'class_transfer';
    case Withdrawal = 'withdrawal';
    case Reactivation = 'reactivation';

    public function label(): string
    {
        return match ($this) {
            self::ClassTransfer => 'Pindah Kelas',
            self::Withdrawal => 'Keluar',
            self::Reactivation => 'Kembali Ikut',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::ClassTransfer => 'info',
            self::Withdrawal => 'danger',
            self::Reactivation => 'success',
        };
    }

    /**
     * Alasan wajib diisi (siswa keluar, AC-ADM-02.13).
     */
    public function requiresReason(): bool
    {
        return $this === self::Withdrawal;
    }
}
