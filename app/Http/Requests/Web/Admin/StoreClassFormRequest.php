<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\StoreSchoolClassRequest;
use App\Http\Requests\Web\CastsFormNumbers;

class StoreClassFormRequest extends StoreSchoolClassRequest
{
    use CastsFormNumbers;

    protected $errorBag = 'class';

    protected function prepareForValidation(): void
    {
        $this->castNumbers(['grade']);
    }
}
