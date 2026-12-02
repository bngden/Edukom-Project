<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\DeviceSource;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * Aturan validasi profil sekolah mitra, dipakai bersama request tambah dan ubah (AD-01).
 */
class SchoolRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(?int $exceptId = null): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:150'],
            // NPSN 8 digit; profil baru dengan NPSN terdaftar ditolak (AC-AD-01.2).
            'npsn' => ['nullable', 'digits:8', Rule::unique('schools', 'npsn')->ignore($exceptId)],
            'address' => ['required', 'string', 'max:255'],
            'regency' => ['required', 'string', 'max:100'],
            'contact_name' => ['nullable', 'string', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            // Titik lokasi dan batas area presensi (AC-AD-01.3); boleh kosong sampai diukur di lapangan.
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'geofence_radius_m' => ['nullable', 'integer', 'min:10', 'max:2000'],
            'device_source' => ['required', new Enum(DeviceSource::class)],
            'requires_physical_sheet' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'name' => 'nama sekolah',
            'npsn' => 'NPSN',
            'address' => 'alamat',
            'regency' => 'kabupaten/kota',
            'contact_name' => 'nama kontak',
            'contact_phone' => 'nomor kontak',
            'latitude' => 'lintang',
            'longitude' => 'bujur',
            'geofence_radius_m' => 'batas area',
            'device_source' => 'sumber perangkat',
            'requires_physical_sheet' => 'wajib lembar presensi fisik',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'npsn.unique' => 'NPSN sudah terdaftar pada sekolah lain.',
            'npsn.digits' => 'NPSN harus 8 angka.',
        ];
    }
}
