<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\FinalizeGroupDivisionRequest;

class FinalizeDivisionFormRequest extends FinalizeGroupDivisionRequest
{
    protected $errorBag = 'finalize';
}
