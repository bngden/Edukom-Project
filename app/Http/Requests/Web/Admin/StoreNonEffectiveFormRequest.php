<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\StoreNonEffectiveDateRequest;

class StoreNonEffectiveFormRequest extends StoreNonEffectiveDateRequest
{
    use AgreementFormInput;

    protected $errorBag = 'nonEffective';

    protected function prepareForValidation(): void
    {
        $this->castIdList('grades');
        $this->castIdList('class_ids');
        $this->merge(['all_day' => $this->input('time') !== 'range']);
    }
}
