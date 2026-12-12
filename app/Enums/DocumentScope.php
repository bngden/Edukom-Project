<?php

namespace App\Enums;

enum DocumentScope: string
{
    case School = 'school';
    case Program = 'program';

    public function label(): string
    {
        return $this === self::School ? 'Per sekolah' : 'Per program';
    }
}
