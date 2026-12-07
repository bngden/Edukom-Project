<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\ImportStudentsRequest;

class ImportStudentsFormRequest extends ImportStudentsRequest
{
    protected $errorBag = 'import';
}
