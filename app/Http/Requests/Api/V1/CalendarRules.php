<?php

namespace App\Http\Requests\Api\V1;

use App\Domain\Calendar\ClockTime;
use App\Enums\NonEffectiveScope;
use App\Enums\Semester;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * Aturan validasi bersama AD-06: kesepakatan jadwal, jam sekolah, dan tanggal tidak efektif.
 */
class CalendarRules
{
    /** Tahun ajaran "2026/2027" (sama dengan modul Data Induk). */
    public const ACADEMIC_YEAR = ['required', 'regex:/^\d{4}\/\d{4}$/'];

    /**
     * Aturan jam: "07.30" atau "07:30".
     *
     * @return list<mixed>
     */
    public static function time(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'string', 'regex:'.ClockTime::PATTERN];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function term(): array
    {
        return [
            'academic_year' => self::ACADEMIC_YEAR,
            'semester' => ['required', new Enum(Semester::class)],
        ];
    }

    /** Hari sekolah: Senin (1) sampai Sabtu (6). */
    public const SCHOOL_DAY = ['required', 'integer', 'between:1,6'];

    /**
     * Isi kesepakatan tanpa tahun ajaran/semester. Semua boleh kosong: kesepakatan yang belum terisi semua
     * berstatus Belum Lengkap (AC-AD-06.8). Kunci yang tidak dikirim tidak berubah.
     *
     * @return array<string, list<mixed>>
     */
    public static function agreement(): array
    {
        return [
            'starts_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'ends_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'agreed_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'school_representative' => ['sometimes', 'nullable', 'string', 'min:3', 'max:150'],
            'edukom_representative' => ['sometimes', 'nullable', 'string', 'min:3', 'max:150'],
            'rows' => ['sometimes', 'array', 'max:60'],
            'rows.*.program_id' => ['required', 'integer'],
            'rows.*.learning_group_id' => ['required', 'integer'],
            'rows.*.weekday' => self::SCHOOL_DAY,
            'rows.*.starts_at' => self::time(),
            'blanko' => ['sometimes', 'nullable', ...self::blankoFile()],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Berkas blangko: PDF atau gambar, maks. 5 MB.
     *
     * @return list<string>
     */
    public static function blankoFile(): array
    {
        return ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function schoolHours(): array
    {
        return [
            ...self::term(),
            'ranges' => ['present', 'array', 'max:6'],
            'ranges.*.weekday' => self::SCHOOL_DAY,
            'ranges.*.starts_at' => self::time(),
            'ranges.*.ends_at' => self::time(),
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function nonEffectiveDate(): array
    {
        return [
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'description' => ['required', 'string', 'min:3', 'max:255'],
            'source' => ['required', 'string', 'min:3', 'max:150'],
            'scope' => ['required', new Enum(NonEffectiveScope::class)],
            'grades' => ['array', Rule::requiredIf(fn () => request('scope') === NonEffectiveScope::Grades->value)],
            'grades.*' => ['integer', 'between:1,6', 'distinct'],
            'class_ids' => ['array', Rule::requiredIf(fn () => request('scope') === NonEffectiveScope::Classes->value)],
            'class_ids.*' => ['integer', 'distinct'],
            'all_day' => ['required', 'boolean'],
            'starts_at' => [...self::time(false), 'required_if:all_day,false,0'],
            'ends_at' => [...self::time(false), 'required_if:all_day,false,0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'academic_year' => 'tahun ajaran',
            'semester' => 'semester',
            'agreed_on' => 'tanggal kesepakatan',
            'school_representative' => 'perwakilan sekolah',
            'edukom_representative' => 'perwakilan Edukom',
            'starts_on' => 'tanggal mulai',
            'ends_on' => 'tanggal selesai',
            'rows' => 'baris jadwal',
            'rows.*.program_id' => 'program',
            'rows.*.learning_group_id' => 'kelompok',
            'rows.*.weekday' => 'hari',
            'rows.*.starts_at' => 'jam mulai',
            'blanko' => 'berkas blangko',
            'class_ids' => 'kelas',
            'note' => 'catatan',
            'ranges' => 'jam sekolah',
            'ranges.*.weekday' => 'hari',
            'ranges.*.starts_at' => 'jam mulai',
            'ranges.*.ends_at' => 'jam selesai',
            'description' => 'keterangan',
            'source' => 'sumber informasi',
            'scope' => 'cakupan',
            'grades' => 'tingkat',
            'all_day' => 'waktu',
            'starts_at' => 'jam mulai',
            'ends_at' => 'jam selesai',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'academic_year.regex' => 'Tahun ajaran harus berformat 2026/2027.',
            'class_ids.required' => 'Pilih minimal satu kelas.',
            'rows.*.starts_at.regex' => 'Jam harus berformat 07.30.',
            'rows.*.weekday.between' => 'Hari harus Senin sampai Sabtu.',
            'ranges.*.weekday.between' => 'Jam sekolah hanya untuk Senin sampai Sabtu.',
            'blanko.mimes' => 'Berkas blangko harus PDF, JPG, atau PNG.',
            'blanko.max' => 'Ukuran berkas blangko maksimal 5 MB.',
            'ranges.*.starts_at.regex' => 'Jam harus berformat 07.30.',
            'ranges.*.ends_at.regex' => 'Jam harus berformat 07.30.',
            'starts_at.regex' => 'Jam harus berformat 07.30.',
            'ends_at.regex' => 'Jam harus berformat 07.30.',
            'ends_on.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'grades.required' => 'Pilih minimal satu tingkat.',
            'class_ids.*.distinct' => 'Kelas dipilih lebih dari sekali.',
            'grades.*.between' => 'Tingkat harus antara 1 dan 6.',
        ];
    }
}
