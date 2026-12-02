<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\TransferStudentClassRequest;
use App\Http\Requests\Web\CastsFormNumbers;

class TransferClassFormRequest extends TransferStudentClassRequest
{
    use CastsFormNumbers;

    protected $errorBag = 'change';

    protected function prepareForValidation(): void
    {
        $this->castNumbers(['to_class_id']);
    }
}
