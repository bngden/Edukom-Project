<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\StoreSchoolCooperationRequest;

class StoreCooperationFormRequest extends StoreSchoolCooperationRequest
{
    protected $errorBag = 'cooperation';
}
