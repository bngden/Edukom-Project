<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\StoreDeviceReferenceRequest;

class StoreDeviceReferenceFormRequest extends StoreDeviceReferenceRequest
{
    protected $errorBag = 'create';
}
