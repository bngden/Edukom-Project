<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\StoreProgramRequest;
use App\Http\Requests\Web\CastsFormNumbers;

class StoreProgramFormRequest extends StoreProgramRequest
{
    use CastsFormNumbers;

    protected $errorBag = 'program';

    protected function prepareForValidation(): void
    {
        $this->castNumbers(['min_grade', 'max_grade', 'planned_meetings']);
    }
}
