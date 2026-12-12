<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\DeviceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListDevicesRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:150'],
            'device_type_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(DeviceStatus::class)],
            // `office` atau id sekolah.
            'location' => ['nullable', 'regex:/^(office|\d+)$/'],
        ];
    }
}
