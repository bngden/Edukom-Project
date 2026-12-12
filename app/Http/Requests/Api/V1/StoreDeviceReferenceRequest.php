<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\DeviceReferenceKind;
use Illuminate\Foundation\Http\FormRequest;

class StoreDeviceReferenceRequest extends FormRequest
{
    public function kind(): DeviceReferenceKind
    {
        return DeviceReferenceKind::fromSlug((string) $this->route('kind')) ?? abort(404);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return DeviceReferenceNameRules::rules($this->kind());
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return DeviceReferenceNameRules::attributes();
    }
}
