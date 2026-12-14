<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreDeviceRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return DeviceRules::rules() + [
            // Pengajuan asal (OW-09.5); kecocokan jenis dan jumlah dicek di domain.
            'procurement_request_item_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return DeviceRules::attributes() + ['procurement_request_item_id' => 'pengajuan asal'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return DeviceRules::messages();
    }
}
