<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\StoreSchoolMouRequest;

class StoreMouFormRequest extends StoreSchoolMouRequest
{
    protected $errorBag = 'mou';
}
