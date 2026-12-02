<?php

namespace App\Http\Requests\Api\V1;

use App\Domain\Calendar\ClockTime;
use App\Enums\NonEffectiveScope;
use App\Enums\Semester;
use App\Enums\Weekday;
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

    /**
     * Isi kesepakatan tanpa tahun ajaran/semester (dipakai juga oleh revisi, yang mewarisinya).
     *
     * @return array<string, list<mixed>>
     */
    public static function agreement(): array
    {
        return [
            'agreed_on' => ['required', 'date_format:Y-m-d'],
            'school_representative' => ['required', 'string', 'min:3', 'max:150'],
            'edukom_representative' => ['required', 'string', 'min:3', 'max:150'],
            'slots' => ['required', 'array', 'min:1', 'max:14'],
            'slots.*.weekday' => ['required', 'integer', new Enum(Weekday::class)],
            'slots.*.starts_at' => self::time(),
            'class_ids' => ['required', 'array', 'min:1'],
            'class_ids.*' => ['integer', 'distinct'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function schoolHours(): array
    {
        return [
            ...self::term(),
            'ranges' => ['present', 'array', 'max:42'],
            'ranges.*.weekday' => ['required', 'integer', new Enum(Weekday::class)],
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
            'slots' => 'hari dan jam',
            'slots.*.weekday' => 'hari',
            'slots.*.starts_at' => 'jam mulai',
            'class_ids' => 'kelas',
            'note' => 'catatan',
            'ranges' => 'jam sekolah',
            'ranges.*.weekday' => 'hari',
            'ranges.*.starts_at' => 'jam mulai',
            'ranges.*.ends_at' => 'jam selesai',
            'starts_on' => 'tanggal mulai',
            'ends_on' => 'tanggal selesai',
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
            'slots.required' => 'Isi minimal satu hari dan jam mulai.',
            'slots.min' => 'Isi minimal satu hari dan jam mulai.',
            'class_ids.required' => 'Pilih minimal satu kelas.',
            'slots.*.starts_at.regex' => 'Jam harus berformat 07.30.',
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
