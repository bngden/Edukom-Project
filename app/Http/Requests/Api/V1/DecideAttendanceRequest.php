<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class DecideAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['decision' => ['required', 'in:valid,invalid'], 'note' => ['required', 'string', 'max:2000'], 'expected_status' => ['nullable', 'string', 'max:30']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['decision' => 'keputusan', 'note' => 'catatan'];
    }
}
