<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\CorrectReadinessRequest;

class CorrectReadinessFormRequest extends CorrectReadinessRequest
{
    protected $errorBag = 'correct';
}
