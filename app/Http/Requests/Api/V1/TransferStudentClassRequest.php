<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class TransferStudentClassRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'to_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            // Tanggal berlaku boleh mundur (AC-ADM-02.13).
            'effective_from' => ['required', 'date_format:Y-m-d'],
            'confirmation_source' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'to_class_id' => 'kelas tujuan',
            'effective_from' => 'tanggal berlaku',
            'confirmation_source' => 'sumber konfirmasi sekolah',
        ];
    }
}
