<?php

namespace App\Enums;

enum FollowUpType: string
{
    case MeetingReview = 'meeting_review';
    case LaptopUnchecked = 'laptop_unchecked';
    case UnplacedStudents = 'unplaced_students';
    case TargetUnmet = 'target_unmet';
    case DateReminder = 'date_reminder';
    case ReplacementCase = 'replacement_case';

    public function label(): string
    {
        return match ($this) {
            self::MeetingReview => 'Perlu Ditinjau',
            self::LaptopUnchecked => 'Laptop Belum Diperiksa',
            self::UnplacedStudents => 'Siswa Belum Ditempatkan',
            self::TargetUnmet => 'Target Pertemuan Belum Terpenuhi',
            self::DateReminder => 'Pengingat Tanggal Tidak Efektif',
            self::ReplacementCase => 'Kasus Penggantian',
        };
    }
}
