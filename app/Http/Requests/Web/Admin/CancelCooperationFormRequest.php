<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\CancelSchoolCooperationRequest;

class CancelCooperationFormRequest extends CancelSchoolCooperationRequest
{
    protected $errorBag = 'cancel';
}
