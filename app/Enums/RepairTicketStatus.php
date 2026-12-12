<?php

namespace App\Enums;

enum RepairTicketStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Repaired = 'repaired';
    case UnrepairableProposed = 'unrepairable_proposed';
    case Unrepairable = 'unrepairable';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Terbuka',
            self::InProgress => 'Dikerjakan',
            self::Repaired => 'Selesai Diperbaiki',
            self::UnrepairableProposed => 'Diajukan Tidak Dapat Diperbaiki',
            self::Unrepairable => 'Tidak Dapat Diperbaiki',
        };
    }
}
