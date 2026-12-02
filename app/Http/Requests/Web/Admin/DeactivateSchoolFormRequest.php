<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\DeactivateSchoolRequest;

class DeactivateSchoolFormRequest extends DeactivateSchoolRequest
{
    protected $errorBag = 'deactivate';
}
