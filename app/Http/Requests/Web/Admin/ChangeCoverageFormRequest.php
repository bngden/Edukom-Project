<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\ChangeCoverageRequest;
use App\Http\Requests\Web\CastsFormNumbers;

class ChangeCoverageFormRequest extends ChangeCoverageRequest
{
    use CastsFormNumbers;

    protected $errorBag = 'coverage';

    protected function prepareForValidation(): void
    {
        // Semua kelas dilepas: checkbox kosong tidak terkirim sama sekali.
        $this->merge(['class_ids' => (array) $this->input('class_ids', [])]);
        $this->castNumbers(['class_ids']);
    }
}
