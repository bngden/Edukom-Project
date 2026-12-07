<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\ReviseScheduleAgreementRequest;

class ReviseAgreementFormRequest extends ReviseScheduleAgreementRequest
{
    use AgreementFormInput;

    protected $errorBag = 'revise';

    protected function prepareForValidation(): void
    {
        $this->keepFilledRows('rows', ['program_id', 'learning_group_id', 'weekday', 'starts_at']);
    }
}
