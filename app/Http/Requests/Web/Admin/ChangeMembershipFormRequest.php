<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\ChangeGroupMembershipRequest;
use App\Http\Requests\Web\CastsFormNumbers;

class ChangeMembershipFormRequest extends ChangeGroupMembershipRequest
{
    use CastsFormNumbers;

    protected $errorBag = 'membership';

    protected function prepareForValidation(): void
    {
        $this->castNumbers(['student_id']);
        $this->merge(['learning_group_id' => $this->filled('learning_group_id') ? (int) $this->input('learning_group_id') : null]);
    }
}
