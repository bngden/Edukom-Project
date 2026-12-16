<?php

namespace App\Http\Requests\Courier;

use Illuminate\Foundation\Http\FormRequest;

class DeliveryRequest extends FormRequest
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
            'recipient_name' => ['required', 'string', 'max:120'],
            'recipient_role' => ['nullable', 'string', 'max:120'],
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
        return ['photo' => 'foto', 'latitude' => 'lokasi', 'longitude' => 'lokasi', 'accuracy' => 'ketelitian lokasi', 'recipient_name' => 'nama penerima', 'scans' => 'unit'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['photo.required' => 'Foto hasil pemasangan wajib diambil dengan kamera.', 'recipient_name.required' => 'Nama penerima di sekolah wajib diisi.', 'scans.required' => 'Pindai minimal satu unit.'];
    }
}
