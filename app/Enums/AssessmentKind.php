<?php

namespace App\Enums;

enum AssessmentKind: string
{
    case Score = 'score';
    case Portfolio = 'portfolio';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Score => 'Nilai',
            self::Portfolio => 'Portofolio',
            self::Both => 'Nilai dan portofolio',
        };
    }
}
