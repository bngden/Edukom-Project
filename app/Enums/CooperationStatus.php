<?php

namespace App\Enums;

/**
 * Status catatan kerja sama. Ditentukan dari tanggal kerja sama, bukan disimpan sebagai kolom (AC-AD-01.7).
 */
enum CooperationStatus: string
{
    case Planned = 'planned';
    case Active = 'active';
    case Ended = 'ended';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Direncanakan',
            self::Active => 'Aktif',
            self::Ended => 'Berakhir',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Planned => 'info',
            self::Active => 'success',
            self::Ended => 'neutral',
        };
    }
}
