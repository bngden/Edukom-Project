<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\StoreScheduleAgreementRequest;

class StoreAgreementFormRequest extends StoreScheduleAgreementRequest
{
    use AgreementFormInput;

    protected $errorBag = 'agreement';

    protected function prepareForValidation(): void
    {
        $this->keepFilledRows('rows', ['program_id', 'learning_group_id', 'weekday', 'starts_at']);
    }
}
