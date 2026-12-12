<?php

namespace App\Enums;

enum NotHeldCategory: string
{
    case TutorAbsent = 'tutor_absent';
    case SchoolIssue = 'school_issue';
    case DeviceIssue = 'device_issue';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::TutorAbsent => 'Tentor tidak hadir',
            self::SchoolIssue => 'Kendala sekolah',
            self::DeviceIssue => 'Kendala perangkat',
            self::Other => 'Lainnya',
        };
    }
}
