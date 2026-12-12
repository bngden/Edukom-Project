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
        return DeviceRules::rules();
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
