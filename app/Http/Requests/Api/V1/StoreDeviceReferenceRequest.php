<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\DeviceReferenceKind;
use Illuminate\Foundation\Http\FormRequest;

class StoreDeviceReferenceRequest extends FormRequest
{
    use CodePrefixRules;

    public function kind(): DeviceReferenceKind
    {
        return DeviceReferenceKind::fromSlug((string) $this->route('kind')) ?? abort(404);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = DeviceReferenceNameRules::rules($this->kind());

        // Tambahkan code_prefix hanya untuk jenis perangkat
        if ($this->kind() === DeviceReferenceKind::DeviceType) {
            $rules = array_merge($rules, $this->codePrefixRules());
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return DeviceReferenceNameRules::attributes();
    }
}
