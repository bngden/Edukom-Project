<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\UpdateSchoolRequest;
use App\Http\Requests\Web\CastsFormNumbers;

class UpdateSchoolFormRequest extends UpdateSchoolRequest
{
    use CastsFormNumbers;

    protected $errorBag = 'edit';

    protected function prepareForValidation(): void
    {
        $this->castNumbers(['geofence_radius_m']);
        $this->merge(['requires_physical_sheet' => $this->boolean('requires_physical_sheet')]);
    }
}
