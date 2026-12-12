<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\StoreNonDeviceIssueRequest;

class StoreNonDeviceIssueFormRequest extends StoreNonDeviceIssueRequest
{
    protected $errorBag = 'issue';
}
