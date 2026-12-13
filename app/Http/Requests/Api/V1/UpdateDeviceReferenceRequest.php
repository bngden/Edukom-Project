<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDeviceReferenceRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $item = $this->route('item');

        return [...DeviceReferenceNameRules::rules($item->kind, $item->id), 'is_damage' => ['sometimes', 'boolean'], 'is_active' => ['prohibited'], 'kind' => ['prohibited']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['is_active.prohibited' => 'Status diubah lewat aksi nonaktifkan/aktifkan.', 'kind.prohibited' => 'Jenis daftar tidak dapat diubah.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return DeviceReferenceNameRules::attributes();
    }
}
