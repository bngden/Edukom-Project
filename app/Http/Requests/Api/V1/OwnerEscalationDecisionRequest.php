<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Keputusan Owner atas kasus tanpa pengganti (OW-05); catatan wajib.
 */
class OwnerEscalationDecisionRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:assign,reschedule,cancel'],
            'note' => ['required', 'string', 'max:2000'],
            'candidate_tutor_id' => ['required_if:decision,assign', 'nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['decision' => 'keputusan', 'note' => 'catatan', 'candidate_tutor_id' => 'tentor pengganti'];
    }
}
