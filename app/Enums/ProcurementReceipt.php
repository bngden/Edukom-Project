<?php

namespace App\Enums;

/**
 * Perkembangan penerimaan perangkat atas pengajuan yang disetujui (AC-OW-09.5).
 */
enum ProcurementReceipt: string
{
    case NotReceived = 'not_received';
    case Partial = 'partial';
    case Complete = 'complete';

    public function label(): string
    {
        return match ($this) {
            self::NotReceived => 'Belum Diterima',
            self::Partial => 'Diterima Sebagian',
            self::Complete => 'Diterima Lengkap',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::NotReceived => 'neutral',
            self::Partial => 'warning',
            self::Complete => 'success',
        };
    }
}
