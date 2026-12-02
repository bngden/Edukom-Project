<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\CalculateSessionPlanRequest;
use App\Http\Requests\Web\CastsFormNumbers;

class SessionPlanFormRequest extends CalculateSessionPlanRequest
{
    use CastsFormNumbers;

    protected $errorBag = 'plan';

    protected function prepareForValidation(): void
    {
        $this->castNumbers(['tutors_per_day', 'tutors_per_session', 'laptops_available']);
    }
}
