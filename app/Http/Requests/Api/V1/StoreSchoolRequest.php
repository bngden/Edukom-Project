<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreSchoolRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...SchoolRules::rules(),
            // Wajib bila ada sekolah mirip (AC-AD-01.2); kewajibannya diperiksa SchoolDuplicates::assertResolved.
            'duplicate_override_reason' => ['nullable', 'string', 'min:5', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...SchoolRules::attributes(), 'duplicate_override_reason' => 'alasan tetap membuat sekolah baru'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return SchoolRules::messages();
    }
}
