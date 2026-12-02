<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\StoreGroupDivisionRequest;
use App\Http\Requests\Web\CastsFormNumbers;

class StoreDivisionFormRequest extends StoreGroupDivisionRequest
{
    use CastsFormNumbers;

    protected $errorBag = 'division';

    protected function prepareForValidation(): void
    {
        $this->castNumbers(['class_ids', 'laptops_per_group', 'students_per_laptop', 'max_members']);
    }
}
