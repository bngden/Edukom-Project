<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\ReactivateStudentRequest;
use App\Http\Requests\Web\CastsFormNumbers;

class ReactivateStudentFormRequest extends ReactivateStudentRequest
{
    use CastsFormNumbers;

    protected $errorBag = 'change';

    protected function prepareForValidation(): void
    {
        $this->castNumbers(['to_class_id']);
    }
}
