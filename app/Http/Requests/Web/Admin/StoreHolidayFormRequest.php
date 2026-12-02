<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\StoreNationalHolidayRequest;

class StoreHolidayFormRequest extends StoreNationalHolidayRequest
{
    protected $errorBag = 'holiday';
}
