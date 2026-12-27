<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\DeviceReferenceKind;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDeviceReferenceRequest extends FormRequest
{
    use CodePrefixRules;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $item = $this->route('item');
        $rules = [...DeviceReferenceNameRules::rules($item->kind, $item->id), 'is_damage' => ['sometimes', 'boolean'], 'is_active' => ['prohibited'], 'kind' => ['prohibited']];

        // Tambahkan code_prefix hanya untuk jenis perangkat
        if ($item->kind === DeviceReferenceKind::DeviceType) {
            $rules = array_merge($rules, $this->codePrefixRules());
        }

        return $rules;
    }

    public function kind(): DeviceReferenceKind
    {
        return $this->route('item')->kind;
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
