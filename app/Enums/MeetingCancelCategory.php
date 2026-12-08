<?php

namespace App\Enums;

/**
 * Kategori pembatalan Pertemuan (AC-AD-09.3). Perlakuan honorarium per kategori diatur di modul honorarium (AD-23/24).
 */
enum MeetingCancelCategory: string
{
    case School = 'cancelled_by_school';
    case Holiday = 'holiday';
    case Edukom = 'cancelled_by_edukom';

    public function label(): string
    {
        return match ($this) {
            self::School => 'Dibatalkan Sekolah',
            self::Holiday => 'Libur',
            self::Edukom => 'Dibatalkan Edukom',
        };
    }
}
