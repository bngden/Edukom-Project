<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\ReplaceSchoolHoursRequest;

class ReplaceHoursFormRequest extends ReplaceSchoolHoursRequest
{
    use AgreementFormInput;

    protected $errorBag = 'hours';

    protected function prepareForValidation(): void
    {
        $this->keepFilledRows('ranges', ['weekday', 'starts_at', 'ends_at'], keepKeys: true);
    }
}
