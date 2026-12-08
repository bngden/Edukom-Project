<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Tunjuk satu atau dua tentor berbeda untuk satu baris kesepakatan (AC-AD-07.3). `coordination_notes` =
 * {tutor_id: dasar koordinasi} untuk tentor yang ketersediaannya Belum Mengisi (AC-AD-07.6).
 */
class AssignScheduleRowRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tutor_id' => ['required', 'integer'],
            'second_tutor_id' => ['nullable', 'integer', 'different:tutor_id'],
            'coordination_notes' => ['nullable', 'array'],
            'coordination_notes.*' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tutor_id' => 'tentor',
            'second_tutor_id' => 'tentor kedua',
            'coordination_notes.*' => 'dasar koordinasi',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['second_tutor_id.different' => 'Tentor kedua harus berbeda dari tentor pertama.'];
    }
}
