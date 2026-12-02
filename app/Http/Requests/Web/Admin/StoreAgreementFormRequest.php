<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\StoreScheduleAgreementRequest;

class StoreAgreementFormRequest extends StoreScheduleAgreementRequest
{
    use AgreementFormInput;

    protected $errorBag = 'agreement';

    protected function prepareForValidation(): void
    {
        $this->keepFilledRows('slots', ['weekday', 'starts_at']);
        $this->castIdList('class_ids');
    }
}
