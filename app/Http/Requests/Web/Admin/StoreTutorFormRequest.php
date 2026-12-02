<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\StoreTutorRequest;

class StoreTutorFormRequest extends StoreTutorRequest
{
    protected $errorBag = 'tutor';
}
