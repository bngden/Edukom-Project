<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\ChangeTutorStatusRequest;

class ChangeTutorStatusFormRequest extends ChangeTutorStatusRequest
{
    protected $errorBag = 'status';
}
