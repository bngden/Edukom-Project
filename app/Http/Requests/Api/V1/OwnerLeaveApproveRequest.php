<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Pengesahan pengganti oleh Owner (OW-04).
 */
class OwnerLeaveApproveRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['replacement_kind' => ['nullable', 'in:temporary,permanent']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['replacement_kind' => 'jenis penggantian'];
    }
}
