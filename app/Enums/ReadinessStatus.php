<?php

namespace App\Enums;

/**
 * Status kesiapan perangkat satu Pertemuan (AD-10). Koreksi Admin hanya memakai NotReady, Partial, atau Ready.
 */
enum ReadinessStatus: string
{
    case NotReady = 'not_ready';
    case Partial = 'partial';
    case Ready = 'ready';
    case Unknown = 'unknown';
    case SchoolDevice = 'school_device';

    public function label(): string
    {
        return match ($this) {
            self::NotReady => 'Belum Siap',
            self::Partial => 'Sebagian Siap',
            self::Ready => 'Siap',
            self::Unknown => 'Tidak Diketahui',
            self::SchoolDevice => 'Perangkat Sekolah',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::NotReady => 'danger',
            self::Partial => 'warning',
            self::Ready => 'success',
            self::Unknown, self::SchoolDevice => 'neutral',
        };
    }

    /**
     * @return list<self>
     */
    public static function correctable(): array
    {
        return [self::NotReady, self::Partial, self::Ready];
    }

    /**
     * Belum Siap menurut AC-AD-10.2: perlu tindak lanjut bila Pertemuannya dalam jendela peringatan.
     */
    public function needsAttention(): bool
    {
        return $this === self::NotReady || $this === self::Partial;
    }
}
