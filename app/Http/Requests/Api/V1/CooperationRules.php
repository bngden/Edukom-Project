<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\SemesterScope;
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
            'semester_scope' => ['required', new Enum(SemesterScope::class)],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after:start_date'],
            'pic_name' => ['nullable', 'string', 'max:150'],
            'pic_phone' => ['nullable', 'string', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'academic_year' => 'tahun ajaran',
            'semester_scope' => 'cakupan semester',
            'start_date' => 'tanggal mulai',
            'end_date' => 'tanggal akhir',
            'pic_name' => 'penanggung jawab sekolah',
            'pic_phone' => 'nomor penanggung jawab',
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
