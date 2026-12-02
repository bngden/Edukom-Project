<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Validation\Rule;

/**
 * Aturan validasi katalog program (AD-03). Hubungan min <= max diperiksa di Programs.
 */
class ProgramRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(?int $exceptId = null): array
    {
        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('programs', 'code')->ignore($exceptId)],
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'min_grade' => ['required', 'integer', 'between:1,6'],
            'max_grade' => ['required', 'integer', 'between:1,6'],
            'planned_meetings' => ['required', 'integer', 'min:1', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'code' => 'kode program',
            'name' => 'nama program',
            'min_grade' => 'tingkat minimum',
            'max_grade' => 'tingkat maksimum',
            'planned_meetings' => 'jumlah pertemuan per semester',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'code.unique' => 'Kode program sudah dipakai.',
            'planned_meetings.min' => 'Jumlah pertemuan harus bilangan bulat positif.',
        ];
    }
}
