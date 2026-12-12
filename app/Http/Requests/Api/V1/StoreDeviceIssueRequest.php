<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreDeviceIssueRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'device_id' => ['required', 'integer', 'exists:devices,id'],
            'category_id' => ['required', 'integer'],
            'description' => ['required', 'string', 'max:2000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['device_id' => 'perangkat', 'category_id' => 'kategori', 'description' => 'uraian', 'photo' => 'foto', 'reason' => 'alasan', 'note' => 'catatan'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['photo.mimes' => 'Foto harus JPG atau PNG.', 'photo.max' => 'Foto maksimal 5 MB.'];
    }
}
