<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\DeviceCondition;
use App\Enums\DeviceReferenceKind;
use Illuminate\Validation\Rule;

class DeviceRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(?int $ignoreId = null, bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'device_type_id' => [$req, 'integer', Rule::exists('device_reference_items', 'id')->where('kind', DeviceReferenceKind::DeviceType->value)->where('is_active', true)],
            'brand' => [$req, 'string', 'max:100'],
            'model_name' => [$req, 'string', 'max:100'],
            'serial_number' => [$req, 'string', 'max:100', Rule::unique('devices', 'serial_number')->ignore($ignoreId)],
            'acquired_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'condition' => ['nullable', Rule::enum(DeviceCondition::class)],
            // null = Kantor Edukom (AC-AD-30.3).
            'school_id' => ['nullable', 'integer', Rule::exists('schools', 'id')->where('is_active', true)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'device_type_id' => 'jenis perangkat', 'brand' => 'merek', 'model_name' => 'tipe', 'serial_number' => 'nomor seri',
            'acquired_on' => 'tanggal perolehan', 'condition' => 'kondisi', 'school_id' => 'lokasi', 'notes' => 'catatan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return ['serial_number.unique' => 'Nomor seri sudah dipakai perangkat lain.', 'device_type_id.exists' => 'Pilih jenis perangkat yang aktif.', 'school_id.exists' => 'Pilih Kantor Edukom atau sekolah mitra yang aktif.'];
    }
}
