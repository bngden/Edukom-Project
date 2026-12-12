<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\DeviceReferenceKind;
use Illuminate\Validation\Rule;

class ProcurementRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => [$req, 'array', 'min:1', 'max:20'],
            'items.*.device_type_id' => ['required', 'integer', Rule::exists('device_reference_items', 'id')->where('kind', DeviceReferenceKind::DeviceType->value)->where('is_active', true)],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.reason' => ['required', 'string', 'max:1000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return ['note' => 'catatan', 'items' => 'kebutuhan', 'items.*.device_type_id' => 'jenis perangkat', 'items.*.quantity' => 'jumlah', 'items.*.reason' => 'alasan', 'attachments' => 'lampiran', 'attachments.*' => 'lampiran'];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return ['attachments.*.mimes' => 'Lampiran harus PDF, JPG, atau PNG.', 'attachments.*.max' => 'Lampiran maksimal 5 MB.', 'items.*.device_type_id.exists' => 'Pilih jenis perangkat yang aktif.'];
    }
}
