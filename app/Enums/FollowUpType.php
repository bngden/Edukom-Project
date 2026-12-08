<?php

namespace App\Enums;

enum FollowUpType: string
{
    case MeetingReview = 'meeting_review';
    case LaptopUnchecked = 'laptop_unchecked';

    public function label(): string
    {
        return match ($this) {
            self::MeetingReview => 'Perlu Ditinjau',
            self::LaptopUnchecked => 'Laptop Belum Diperiksa',
        };
    }
}
