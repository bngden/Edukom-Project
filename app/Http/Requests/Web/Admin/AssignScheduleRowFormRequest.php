<?php

namespace App\Http\Requests\Web\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Dialog "Tunjuk tentor": dasar koordinasi diisi per posisi tentor (note_1, note_2), lalu dipetakan ke tutor_id.
 */
class AssignScheduleRowFormRequest extends FormRequest
{
    protected $errorBag = 'assign';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'row_id' => ['required', 'integer'],
            'tutor_id' => ['required', 'integer'],
            'second_tutor_id' => ['nullable', 'integer', 'different:tutor_id'],
            'note_1' => ['nullable', 'string', 'max:255'],
            'note_2' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['tutor_id' => 'tentor', 'second_tutor_id' => 'tentor kedua', 'note_1' => 'dasar koordinasi', 'note_2' => 'dasar koordinasi'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['second_tutor_id.different' => 'Tentor kedua harus berbeda dari tentor pertama.'];
    }

    /**
     * @return array{tutor_id: int, second_tutor_id: int|null, coordination_notes: array<int, string|null>}
     */
    public function payload(): array
    {
        $first = (int) $this->validated('tutor_id');
        $second = $this->validated('second_tutor_id') === null ? null : (int) $this->validated('second_tutor_id');

        return [
            'tutor_id' => $first,
            'second_tutor_id' => $second,
            'coordination_notes' => [$first => $this->validated('note_1')] + ($second === null ? [] : [$second => $this->validated('note_2')]),
        ];
    }
}
