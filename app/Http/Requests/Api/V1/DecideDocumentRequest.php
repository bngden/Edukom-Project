<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class DecideDocumentRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'results' => ['required', 'array', 'min:1', 'max:30'],
            'results.*.criterion' => ['required', 'string', 'max:200'],
            'results.*.met' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['results' => 'hasil kriteria', 'results.*.criterion' => 'kriteria', 'results.*.met' => 'hasil kriteria', 'note' => 'catatan'];
    }
}
