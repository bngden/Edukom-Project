<?php

namespace App\Domain\Replacement;

use RuntimeException;

class CaseNotApprovable extends RuntimeException
{
    /**
     * @param  list<string>  $reasons
     */
    public function __construct(public readonly array $reasons)
    {
        parent::__construct(implode(' ', $reasons));
    }
}
