<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\RescheduleMeetingRequest;

class RescheduleMeetingFormRequest extends RescheduleMeetingRequest
{
    protected $errorBag = 'reschedule';
}
