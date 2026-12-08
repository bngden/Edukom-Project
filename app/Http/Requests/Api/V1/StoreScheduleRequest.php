<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Buat jadwal dari satu kesepakatan (AC-AD-07.1).
 */
class StoreScheduleRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['schedule_agreement_id' => ['required', 'integer']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['schedule_agreement_id' => 'kesepakatan'];
    }
}
