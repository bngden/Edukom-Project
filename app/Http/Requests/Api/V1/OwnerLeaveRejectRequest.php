<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Penolakan izin oleh Owner dengan alasan baku (OW-04).
 */
class OwnerLeaveRejectRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['rejection_reason_id' => ['required', 'integer'], 'note' => ['nullable', 'string', 'max:1000']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['rejection_reason_id' => 'alasan penolakan', 'note' => 'catatan'];
    }
}
