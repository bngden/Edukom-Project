<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\StoreEnrollmentFormRequest;
use App\Http\Requests\Web\CastsFormNumbers;

class StoreEnrollmentFormFormRequest extends StoreEnrollmentFormRequest
{
    use CastsFormNumbers;

    protected $errorBag = 'form';

    protected function prepareForValidation(): void
    {
        $this->castNumbers(['class_ids', 'supersedes_id']);
    }
}
