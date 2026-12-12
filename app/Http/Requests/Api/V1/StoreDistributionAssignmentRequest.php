<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\DistributionKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDistributionAssignmentRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(DistributionKind::class)],
            'school_id' => ['required', 'integer', 'exists:schools,id'],
            'courier_id' => ['required', 'integer'],
            'scheduled_at' => ['required', 'date_format:Y-m-d H:i'],
            'meeting_ids' => ['required', 'array', 'min:1', 'max:50'],
            'meeting_ids.*' => ['integer'],
            'device_ids' => ['required', 'array', 'min:1', 'max:200'],
            'device_ids.*' => ['integer'],
            'note' => ['nullable', 'string', 'max:1000'],
            'source_issue_id' => ['nullable', 'integer', 'exists:device_issue_reports,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['kind' => 'jenis', 'school_id' => 'sekolah', 'courier_id' => 'Kurir', 'scheduled_at' => 'waktu', 'meeting_ids' => 'Pertemuan', 'device_ids' => 'unit perangkat', 'note' => 'catatan', 'reason' => 'alasan'];
    }
}
