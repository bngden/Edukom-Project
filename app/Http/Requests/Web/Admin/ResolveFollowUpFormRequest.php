<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\ResolveFollowUpRequest;

class ResolveFollowUpFormRequest extends ResolveFollowUpRequest
{
    protected $errorBag = 'resolve';
}
