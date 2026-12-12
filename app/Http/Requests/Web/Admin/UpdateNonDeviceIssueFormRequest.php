<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\UpdateNonDeviceIssueRequest;

class UpdateNonDeviceIssueFormRequest extends UpdateNonDeviceIssueRequest
{
    protected $errorBag = 'progress';
}
