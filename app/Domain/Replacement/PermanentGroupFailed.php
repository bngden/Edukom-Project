<?php

namespace App\Domain\Replacement;

use RuntimeException;

class PermanentGroupFailed extends RuntimeException
{
    /**
     * @param  array<int, list<string>>  $byCase
     */
    public function __construct(public readonly array $byCase)
    {
        parent::__construct('Penggantian Tetap gagal pemeriksaan.');
    }
}
