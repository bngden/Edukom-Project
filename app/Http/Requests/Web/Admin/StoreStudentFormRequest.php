<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\StoreStudentRequest;
use App\Http\Requests\Web\CastsFormNumbers;

class StoreStudentFormRequest extends StoreStudentRequest
{
    use CastsFormNumbers;

    protected $errorBag = 'student';

    protected function prepareForValidation(): void
    {
        // NIS dan NISN sengaja TIDAK di-cast: harus tetap teks agar nol di depan tidak hilang.
        $this->castNumbers(['school_class_id']);
    }
}
