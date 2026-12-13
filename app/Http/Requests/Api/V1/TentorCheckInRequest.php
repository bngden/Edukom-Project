<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

class TentorCheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === Role::Tentor;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['required', 'numeric', 'min:0', 'max:100000'],
            // Waktu HP saat tombol ditekan; hanya dipakai dari antrean offline dan bila selisihnya masuk akal.
            'client_at' => ['nullable', 'date'],
            'from_meeting_id' => ['sometimes', 'integer'],
            'to_meeting_id' => ['sometimes', 'integer'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['lat' => 'lintang', 'lng' => 'bujur', 'accuracy' => 'ketelitian lokasi', 'client_at' => 'waktu perangkat'];
    }

    /** @return array{lat: float, lng: float, accuracy: float, client_at: ?string} */
    public function fix(): array
    {
        return ['lat' => (float) $this->validated('lat'), 'lng' => (float) $this->validated('lng'), 'accuracy' => (float) $this->validated('accuracy'), 'client_at' => $this->validated('client_at')];
    }
}
