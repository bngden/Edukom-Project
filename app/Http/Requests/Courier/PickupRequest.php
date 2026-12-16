<?php

namespace App\Http\Requests\Courier;

use Illuminate\Foundation\Http\FormRequest;

class PickupRequest extends FormRequest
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
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['required', 'numeric', 'min:0', 'max:100000'],
            'client_token' => ['required', 'string', 'max:64'],
            'scans' => ['required', 'array', 'min:1', 'max:200'],
            'scans.*.code' => ['required', 'string', 'max:300'],
            'scans.*.method' => ['nullable', 'in:qr,manual'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['photo' => 'foto', 'latitude' => 'lokasi', 'longitude' => 'lokasi', 'accuracy' => 'ketelitian lokasi', 'scans' => 'unit'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['photo.required' => 'Foto kondisi perangkat wajib diambil dengan kamera sebelum dikemas.', 'scans.required' => 'Pindai minimal satu unit.'];
    }
}
