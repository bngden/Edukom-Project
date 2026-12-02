<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class ReactivateStudentRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'effective_from' => ['required', 'date_format:Y-m-d'],
            'confirmation_source' => ['required', 'string', 'min:3', 'max:255'],
            // Opsional: kembali ke kelas yang berbeda.
            'to_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'effective_from' => 'tanggal berlaku',
            'confirmation_source' => 'sumber konfirmasi sekolah',
            'to_class_id' => 'kelas tujuan',
        ];
    }
}
