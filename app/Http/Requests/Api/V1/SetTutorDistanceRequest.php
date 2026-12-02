<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class SetTutorDistanceRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'school_id' => ['required', 'integer', 'exists:schools,id'],
            // Km dengan satu desimal; batas atas diperiksa di TutorDistances::set.
            'km' => ['required', 'numeric', 'min:0.1', 'max:9999.9'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['school_id' => 'sekolah', 'km' => 'jarak', 'note' => 'catatan'];
    }
}
