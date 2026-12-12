<?php

namespace App\Enums;

enum ReportStatus: string
{
    case Submitted = 'submitted';
    case Verified = 'verified';
    case NeedsRevision = 'needs_revision';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Menunggu Verifikasi',
            self::Verified => 'Terverifikasi',
            self::NeedsRevision => 'Perlu Perbaikan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Submitted => 'neutral',
            self::Verified => 'success',
            self::NeedsRevision => 'warning',
        };
    }
}
