<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\UpdateProgramRequest;
use App\Http\Requests\Web\CastsFormNumbers;

class UpdateProgramFormRequest extends UpdateProgramRequest
{
    use CastsFormNumbers;

    protected $errorBag = 'editProgram';

    protected function prepareForValidation(): void
    {
        $this->castNumbers(['min_grade', 'max_grade', 'planned_meetings']);
    }
}
