<?php

namespace App\Http\Requests\Courier;

use Illuminate\Foundation\Http\FormRequest;

class StoreIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'device_id' => ['required', 'integer', 'exists:devices,id'],
            'category_id' => ['required', 'integer'],
            'description' => ['required', 'string', 'max:2000'],
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'client_token' => ['required', 'string', 'max:64'],
            'client_created_at' => ['nullable', 'date'],
            'assignment_unit_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['device_id' => 'perangkat', 'category_id' => 'kategori kendala', 'description' => 'uraian', 'photo' => 'foto', 'client_token' => 'token kiriman'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['photo.required' => 'Foto perangkat wajib diambil.', 'photo.mimes' => 'Foto harus JPG atau PNG.', 'photo.max' => 'Foto maksimal 5 MB.'];
    }
}
