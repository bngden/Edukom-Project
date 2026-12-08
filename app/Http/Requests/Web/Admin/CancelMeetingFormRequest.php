<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\CancelMeetingRequest;

class CancelMeetingFormRequest extends CancelMeetingRequest
{
    protected $errorBag = 'cancel';
}
