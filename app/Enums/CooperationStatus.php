<?php

namespace App\Enums;

/**
 * Status catatan kerja sama. Ditentukan dari tanggal kerja sama, bukan disimpan sebagai kolom;
 * pembatalan oleh Admin disimpan dan menang atas perhitungan tanggal (AC-AD-01.6).
 */
enum CooperationStatus: string
{
    case Planned = 'planned';
    case Active = 'active';
    case Ended = 'ended';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Direncanakan',
            self::Active => 'Aktif',
            self::Ended => 'Berakhir',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Planned => 'info',
            self::Active => 'success',
            self::Ended => 'neutral',
            self::Cancelled => 'danger',
        };
    }
}
