<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\SetTutorDistanceRequest;
use App\Http\Requests\Web\CastsFormNumbers;

class SetDistanceFormRequest extends SetTutorDistanceRequest
{
    use CastsFormNumbers;

    protected $errorBag = 'distance';

    protected function prepareForValidation(): void
    {
        $this->castNumbers(['school_id']);

        // Form Indonesia mengirim desimal dengan koma.
        if (is_string($km = $this->input('km'))) {
            $this->merge(['km' => str_replace(',', '.', $km)]);
        }
    }
}
