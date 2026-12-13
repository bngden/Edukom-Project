<?php

namespace App\Enums;

enum CorrectionKind: string
{
    case ForgotCheckOut = 'forgot_check_out';
    case ForgotCheckIn = 'forgot_check_in';
    case LocationFailed = 'location_failed';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::ForgotCheckOut => 'Lupa Presensi Pulang',
            self::ForgotCheckIn => 'Lupa Presensi Masuk',
            self::LocationFailed => 'Lokasi Gagal',
            self::Other => 'Lainnya',
        };
    }
}
