<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class BulkDecideAttendanceRequest extends FormRequest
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
        return ['ids' => ['required', 'array', 'min:1', 'max:200'], 'ids.*' => ['integer', 'distinct'], 'decision' => ['required', 'in:valid,invalid'], 'note' => ['required', 'string', 'max:2000']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['ids' => 'presensi', 'decision' => 'keputusan', 'note' => 'catatan'];
    }
}
