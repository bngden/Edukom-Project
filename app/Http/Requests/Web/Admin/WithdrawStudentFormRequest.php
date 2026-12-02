<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\WithdrawStudentRequest;

class WithdrawStudentFormRequest extends WithdrawStudentRequest
{
    protected $errorBag = 'change';
}
