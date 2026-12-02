<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\UpdateSchoolCooperationRequest;

class UpdateCooperationFormRequest extends UpdateSchoolCooperationRequest
{
    protected $errorBag = 'editCooperation';
}
