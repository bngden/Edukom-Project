<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ReplacementKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Satu request untuk semua aksi pada kasus penggantian; aturan menyesuaikan nama rute.
 */
class ReplacementActionRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $base = ['correction_reason' => ['nullable', 'string', 'max:1000']];

        return $base + match ($this->route()?->getActionMethod()) {
            'rejectLeave', 'rejectCandidate' => ['rejection_reason_id' => ['required', 'integer'], 'note' => ['nullable', 'string', 'max:1000']],
            'assignDirect' => ['candidate_tutor_id' => ['required', 'integer', 'exists:tutors,id'], 'replacement_kind' => ['nullable', Rule::in(['temporary'])], 'willingness_note' => ['required', 'string', 'max:1000']],
            'sendRequest' => ['candidate_tutor_id' => ['required', 'integer', 'exists:tutors,id'], 'case_ids' => ['required', 'array', 'min:1', 'max:100'], 'case_ids.*' => ['integer', 'distinct']],
            'candidatesFor' => ['case_ids' => ['required', 'array', 'min:1', 'max:100'], 'case_ids.*' => ['integer', 'distinct']],
            'escalate' => ['note' => ['required', 'string', 'max:2000']],
            'applyDecision' => ['date' => ['nullable', 'date_format:Y-m-d'], 'starts_at' => ['nullable', 'regex:/^\\d{1,2}[:.]\\d{2}$/'], 'reason' => ['nullable', 'string', 'max:1000'], 'coordination_result' => ['nullable', 'string', 'max:2000']],
            'cancel' => ['reason' => ['required', 'string', 'max:1000']],
            'approve' => ['case_ids' => ['required', 'array', 'min:1', 'max:100'], 'case_ids.*' => ['integer', 'distinct'], 'replacement_kind' => ['required', Rule::enum(ReplacementKind::class)]],
            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['rejection_reason_id' => 'alasan penolakan', 'note' => 'catatan', 'candidate_tutor_id' => 'calon pengganti', 'willingness_note' => 'catatan kesediaan',
            'reason' => 'alasan', 'case_ids' => 'kasus', 'replacement_kind' => 'jenis penggantian', 'correction_reason' => 'alasan koreksi'];
    }
}
