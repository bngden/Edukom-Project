<?php

namespace App\Enums;

/** Status validasi presensi (AD-22). */
enum AttendanceStatus: string
{
    case Pending = 'pending';
    case NeedsClarification = 'needs_clarification';
    case Valid = 'valid';
    case Invalid = 'invalid';
    case Absent = 'absent';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum Divalidasi',
            self::NeedsClarification => 'Perlu Klarifikasi',
            self::Valid => 'Sah',
            self::Invalid => 'Tidak Sah',
            self::Absent => 'Tidak Hadir',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Valid => 'success',
            self::NeedsClarification, self::Pending => 'warning',
            self::Invalid, self::Absent => 'danger',
        };
    }
}
