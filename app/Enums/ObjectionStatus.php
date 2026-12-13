<?php

namespace App\Enums;

enum ObjectionStatus: string
{
    case Pending = 'pending';
    case InfoRequested = 'info_requested';
    case Rejected = 'rejected';
    case Proposed = 'proposed';
    case Settled = 'settled';
    case OwnerRejected = 'owner_rejected';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Tanggapan',
            self::InfoRequested => 'Menunggu Informasi Tambahan',
            self::Rejected => 'Ditolak',
            self::Proposed => 'Diajukan kepada Owner',
            self::Settled => 'Disetujui Owner',
            self::OwnerRejected => 'Ditolak Owner',
            self::Withdrawn => 'Ditarik Tentor',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending, self::InfoRequested => 'warning',
            self::Proposed => 'info',
            self::Settled => 'success',
            self::Rejected, self::OwnerRejected => 'danger',
            self::Withdrawn => 'neutral',
        };
    }

    /** @return list<self> */
    public static function open(): array
    {
        return [self::Pending, self::InfoRequested];
    }
}
