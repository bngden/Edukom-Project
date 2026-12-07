<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\UpdateScheduleAgreementRequest;

class UpdateAgreementFormRequest extends UpdateScheduleAgreementRequest
{
    use AgreementFormInput;

    protected $errorBag = 'agreementEdit';

    protected function prepareForValidation(): void
    {
        $this->keepFilledRows('rows', ['program_id', 'learning_group_id', 'weekday', 'starts_at']);
    }
}
