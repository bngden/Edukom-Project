<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\DeviceSource;
use Illuminate\Validation\Rules\Enum;

/**
 * Aturan validasi catatan kerja sama sekolah (AD-01). Pemeriksaan tanggal beririsan
 * dilakukan di SchoolCooperations (butuh kunci baris), bukan di sini.
 */
class CooperationRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after:start_date'],
            // Sumber perangkat dicatat per kerja sama (AC-AD-01.5).
            'device_source' => ['required', new Enum(DeviceSource::class)],
            // Nomor dokumen teks bebas dan catatan opsional; isi MoU tidak disimpan (AC-AD-01.8).
            'document_number' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'academic_year' => 'tahun ajaran',
            'start_date' => 'tanggal mulai',
            'end_date' => 'tanggal akhir',
            'device_source' => 'sumber perangkat',
            'document_number' => 'nomor dokumen',
            'note' => 'catatan',
            'mou' => 'berkas MoU',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'academic_year.regex' => 'Tahun ajaran harus berformat 2026/2027.',
            'end_date.after' => 'Tanggal akhir harus setelah tanggal mulai.',
        ];
    }

    /**
     * Berkas MoU: PDF atau gambar hasil pindai, maksimal 10 MB.
     *
     * @return list<mixed>
     */
    public static function mouFileRule(): array
    {
        return ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'];
    }
}
