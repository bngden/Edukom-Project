<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class AddDistributionUnitRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'device_id' => ['required', 'integer'],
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
