<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class ProcurementWarningsRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['device_type_ids' => ['required', 'array', 'min:1', 'max:20'], 'device_type_ids.*' => ['integer']];
    }
}
