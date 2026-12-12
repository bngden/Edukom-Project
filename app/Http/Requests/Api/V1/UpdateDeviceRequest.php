<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDeviceRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return DeviceRules::rules($this->route('device')->id, partial: true);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return DeviceRules::attributes();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return DeviceRules::messages();
    }
}
