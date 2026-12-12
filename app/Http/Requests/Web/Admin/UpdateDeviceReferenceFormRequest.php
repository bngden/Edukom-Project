<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\UpdateDeviceReferenceRequest;

class UpdateDeviceReferenceFormRequest extends UpdateDeviceReferenceRequest
{
    protected $errorBag = 'edit';
}
