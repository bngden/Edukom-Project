<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\TutorInactiveReason;
use App\Enums\TutorStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class ChangeTutorStatusRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', new Enum(TutorStatus::class)],
            // Tanggal berlaku boleh mundur (AC-ADM-05.5).
            'effective_from' => ['required', 'date_format:Y-m-d'],
            // Kewajiban per alasan diperiksa di Tutors::changeStatus.
            'reason_code' => ['nullable', new Enum(TutorInactiveReason::class)],
            'reason_note' => ['nullable', 'string', 'max:255'],
            'return_on' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => 'status',
            'effective_from' => 'tanggal berlaku',
            'reason_code' => 'alasan',
            'reason_note' => 'keterangan',
            'return_on' => 'tanggal kembali',
        ];
    }
}
