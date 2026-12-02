<?php

namespace App\Http\Requests\Api\V1;

use App\Domain\Calendar\ClockTime;
use App\Enums\Semester;
use App\Enums\Weekday;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

/**
 * Draf jadwal (ADM-08): satu tanggal (tanpa weekday) atau pola mingguan (weekday + tanggal awal dan akhir).
 */
class StoreScheduleDraftRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', new Enum(Semester::class)],
            'program_assignment_id' => ['required', 'integer'],
            'learning_group_id' => ['required', 'integer'],
            'tutor_id' => ['required', 'integer'],
            'second_tutor_id' => ['nullable', 'integer', 'different:tutor_id'],
            'starts_at' => ['required', 'string', 'regex:'.ClockTime::PATTERN],
            'weekday' => ['nullable', 'integer', new Enum(Weekday::class)],
            'first_date' => ['required', 'date_format:Y-m-d'],
            'last_date' => ['nullable', 'required_with:weekday', 'date_format:Y-m-d', 'after_or_equal:first_date'],
            'coordination_notes' => ['nullable', 'array'],
            'coordination_notes.*' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'academic_year' => 'tahun ajaran',
            'semester' => 'semester',
            'program_assignment_id' => 'penetapan program',
            'learning_group_id' => 'kelompok',
            'tutor_id' => 'tentor',
            'second_tutor_id' => 'tentor kedua',
            'starts_at' => 'jam mulai',
            'weekday' => 'hari',
            'first_date' => 'tanggal awal',
            'last_date' => 'tanggal akhir',
            'coordination_notes.*' => 'dasar koordinasi',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'academic_year.regex' => 'Tahun ajaran harus berformat 2026/2027.',
            'starts_at.regex' => 'Jam harus berformat 07.30.',
            'second_tutor_id.different' => 'Tentor kedua harus berbeda dari tentor pertama.',
            'last_date.required_with' => 'Pola mingguan wajib memiliki tanggal akhir.',
            'last_date.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ];
    }
}
