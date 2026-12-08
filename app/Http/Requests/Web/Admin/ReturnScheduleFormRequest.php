<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\ReturnScheduleRequest;

class ReturnScheduleFormRequest extends ReturnScheduleRequest
{
    protected $errorBag = 'return';
}
