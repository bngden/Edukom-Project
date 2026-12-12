<?php

namespace App\Enums;

enum NonDeviceIssueCategory: string
{
    case SchoolClosed = 'school_closed';
    case PowerNetwork = 'power_network';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::SchoolClosed => 'Sekolah tutup',
            self::PowerNetwork => 'Listrik atau jaringan',
            self::Other => 'Lainnya',
        };
    }
}
