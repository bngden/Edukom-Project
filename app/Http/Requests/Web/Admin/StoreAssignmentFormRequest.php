<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\StoreProgramAssignmentRequest;
use App\Http\Requests\Web\CastsFormNumbers;

class StoreAssignmentFormRequest extends StoreProgramAssignmentRequest
{
    use CastsFormNumbers;

    protected $errorBag = 'assignment';

    protected function prepareForValidation(): void
    {
        $this->castNumbers(['program_id', 'class_ids']);
    }
}
