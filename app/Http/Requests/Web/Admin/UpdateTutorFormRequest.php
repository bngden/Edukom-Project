<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\UpdateTutorRequest;

class UpdateTutorFormRequest extends UpdateTutorRequest
{
    protected $errorBag = 'edit';
}
