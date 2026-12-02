<?php

namespace App\Enums;

/**
 * Sumber perangkat pembelajaran di sekolah (AD-01). Sekolah dengan komputer sendiri tidak dihitung
 * dalam kebutuhan laptop dan tidak menghasilkan permintaan pengantaran perangkat (AC-AD-01.4).
 */
enum DeviceSource: string
{
    case EdukomLaptop = 'edukom_laptop';
    case SchoolComputer = 'school_computer';

    public function label(): string
    {
        return match ($this) {
            self::EdukomLaptop => 'Laptop Edukom',
            self::SchoolComputer => 'Komputer Sekolah',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::EdukomLaptop => 'laptop_mac',
            self::SchoolComputer => 'desktop_windows',
        };
    }

    /**
     * Sekolah ini membutuhkan pengantaran laptop Edukom.
     */
    public function needsDeviceDelivery(): bool
    {
        return $this === self::EdukomLaptop;
    }
}
