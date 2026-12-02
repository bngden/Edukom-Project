<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\RenameLearningGroupRequest;

class RenameGroupFormRequest extends RenameLearningGroupRequest
{
    protected $errorBag = 'rename';
}
