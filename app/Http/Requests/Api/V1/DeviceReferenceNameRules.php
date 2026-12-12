<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\DeviceReferenceKind;
use Illuminate\Validation\Rule;

/**
 * Aturan nama butir rujukan perangkat: 3–150 karakter, unik per jenis tanpa membedakan huruf.
 */
class DeviceReferenceNameRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(DeviceReferenceKind $kind, ?int $ignoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:150', Rule::unique('device_reference_items', 'name')->where('kind', $kind->value)->ignore($ignoreId)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return ['name' => 'nama'];
    }
}
