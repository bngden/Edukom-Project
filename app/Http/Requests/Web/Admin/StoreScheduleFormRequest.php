<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\StoreScheduleRequest;

class StoreScheduleFormRequest extends StoreScheduleRequest
{
    protected $errorBag = 'schedule';
}
