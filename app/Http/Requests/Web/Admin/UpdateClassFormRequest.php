<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\UpdateSchoolClassRequest;
use App\Http\Requests\Web\CastsFormNumbers;

class UpdateClassFormRequest extends UpdateSchoolClassRequest
{
    use CastsFormNumbers;

    protected $errorBag = 'editClass';

    protected function prepareForValidation(): void
    {
        $this->castNumbers(['grade']);
    }
}
