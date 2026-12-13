<?php

namespace App\Enums;

enum CorrectionKind: string
{
    case ForgotCheckOut = 'forgot_check_out';
    case ForgotCheckIn = 'forgot_check_in';
    case LocationFailed = 'location_failed';
    case RejectedBySystem = 'rejected_by_system';
    case DeviceIssue = 'device_issue';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::ForgotCheckOut => 'Lupa Presensi Pulang',
            self::ForgotCheckIn => 'Lupa Presensi Masuk',
            self::LocationFailed => 'Lokasi atau Sinyal Gagal',
            self::RejectedBySystem => 'Presensi Ditolak Sistem',
            self::DeviceIssue => 'Perangkat Bermasalah',
            self::Other => 'Lainnya',
        };
    }
}
