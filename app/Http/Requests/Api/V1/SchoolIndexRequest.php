<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SchoolIndexRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:150'],
            'regency' => ['nullable', 'string', 'max:100'],
            'show_test' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'all'])],
        ];
    }
}
