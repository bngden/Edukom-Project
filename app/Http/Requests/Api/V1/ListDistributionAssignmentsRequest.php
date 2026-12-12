<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\DistributionKind;
use App\Enums\DistributionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListDistributionAssignmentsRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(DistributionStatus::class)],
            'kind' => ['nullable', Rule::enum(DistributionKind::class)],
            'school_id' => ['nullable', 'integer'],
            'courier_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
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
