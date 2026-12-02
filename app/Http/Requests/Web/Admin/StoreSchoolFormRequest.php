<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\StoreSchoolRequest;
use App\Http\Requests\Web\CastsFormNumbers;

class StoreSchoolFormRequest extends StoreSchoolRequest
{
    use CastsFormNumbers;

    protected $errorBag = 'create';

    protected function prepareForValidation(): void
    {
        $this->castNumbers(['geofence_radius_m']);
        $this->merge(['requires_physical_sheet' => $this->boolean('requires_physical_sheet')]);
    }
}
