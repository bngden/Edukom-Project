<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class WithdrawStudentRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'effective_from' => ['required', 'date_format:Y-m-d'],
            // Alasan wajib untuk siswa keluar (AC-ADM-02.13).
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'confirmation_source' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'effective_from' => 'tanggal berlaku',
            'reason' => 'alasan',
            'confirmation_source' => 'sumber konfirmasi sekolah',
        ];
    }
}
