<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\UpdateGroupDivisionRequest;
use App\Http\Requests\Web\CastsFormNumbers;

class UpdateDivisionFormRequest extends UpdateGroupDivisionRequest
{
    use CastsFormNumbers;

    protected $errorBag = 'basics';

    protected function prepareForValidation(): void
    {
        $this->castNumbers(['laptops_per_group', 'students_per_laptop', 'max_members']);
        $this->merge(['repropose' => $this->boolean('repropose')]);
    }
}
