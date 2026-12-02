<?php

namespace App\Enums;

/**
 * Status penetapan program (AC-ADM-03.3). Dihitung dari ada/tidaknya kelas dalam cakupan,
 * bukan disimpan sebagai kolom. Penetapan Incomplete tidak dapat dipakai menyusun jadwal.
 */
enum ProgramAssignmentStatus: string
{
    case Incomplete = 'incomplete';
    case Ready = 'ready';

    public function label(): string
    {
        return match ($this) {
            self::Incomplete => 'Belum Lengkap',
            self::Ready => 'Siap',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Incomplete => 'warning',
            self::Ready => 'success',
        };
    }

    public function canBeScheduled(): bool
    {
        return $this === self::Ready;
    }
}
