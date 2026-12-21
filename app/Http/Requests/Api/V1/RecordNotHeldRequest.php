<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\NotHeldCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordNotHeldRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'meeting_id' => ['required', 'integer', 'exists:meetings,id'],
            'tutor_id' => ['required', 'integer', 'exists:tutors,id'],
            'category' => ['required', Rule::enum(NotHeldCategory::class)],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['meeting_id' => 'Pertemuan', 'tutor_id' => 'tentor', 'category' => 'kategori', 'reason' => 'alasan'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['category.required' => 'Pilih kategori penyebab.', 'category.enum' => 'Pilih kategori penyebab.'];
    }
}
