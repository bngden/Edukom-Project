<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\DistributionKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EligibleDevicesRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(DistributionKind::class)],
            'school_id' => ['required', 'integer', 'exists:schools,id'],
            'meeting_ids' => ['required_unless:kind,pickup', 'array', 'max:50'],
            'meeting_ids.*' => ['integer'],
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
