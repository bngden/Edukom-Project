<?php

namespace App\Enums;

enum IssueReportStatus: string
{
    case Submitted = 'submitted';
    case Rejected = 'rejected';
    case Confirmed = 'confirmed';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Menunggu Verifikasi',
            self::Rejected => 'Ditolak',
            self::Confirmed => 'Kerusakan Dikonfirmasi',
            self::Closed => 'Ditutup',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Submitted => 'warning',
            self::Rejected => 'neutral',
            self::Confirmed => 'info',
            self::Closed => 'success',
        };
    }
}
