<?php

namespace App\Enums;

enum DocumentPeriod: string
{
    case Yearly = 'yearly';
    case Semester = 'semester';

    public function label(): string
    {
        return $this === self::Yearly ? 'Tahunan' : 'Semesteran';
    }
}
