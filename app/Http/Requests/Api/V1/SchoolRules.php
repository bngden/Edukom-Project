<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Validation\Rule;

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
            // NPSN 8 digit wajib; profil baru dengan NPSN terdaftar ditolak (AC-AD-01.2, AC-AD-01.3).
            'npsn' => ['required', 'digits:8', Rule::unique('schools', 'npsn')->ignore($exceptId)],
            'address' => ['required', 'string', 'max:255'],
            'regency' => ['required', 'string', 'max:100'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'pic_name' => ['required', 'string', 'max:150'],
            // Titik lokasi dan radius area sekolah (AC-AD-01.4); boleh kosong sampai diukur di lapangan.
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'geofence_radius_m' => ['nullable', 'integer', 'min:10', 'max:2000'],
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
            'contact_phone' => 'nomor kontak sekolah',
            'pic_name' => 'nama penanggung jawab',
            'latitude' => 'lintang',
            'longitude' => 'bujur',
            'geofence_radius_m' => 'radius area',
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
