<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmDeviceIssueRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:1000'],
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
