<?php

namespace App\Http\Requests\Web\Admin;

use App\Models\StudentEnrollment;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Ubah identitas siswa (nama, NIS, NISN) dari halaman Peserta & Kelas. */
class UpdateStudentFormRequest extends FormRequest
{
    protected $errorBag = 'editStudent';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var StudentEnrollment $enrollment */
        $enrollment = $this->route('enrollment');

        return [
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'nis' => [
                'nullable', 'string', 'max:30',
                // NIS unik per sekolah (AC-ADM-02.6); siswa ini sendiri dikecualikan.
                function (string $attribute, mixed $value, Closure $fail) use ($enrollment) {
                    if (blank($value)) {
                        return;
                    }

                    $taken = StudentEnrollment::query()
                        ->where('school_id', $enrollment->school_id)
                        ->where('nis', trim((string) $value))
                        ->where('student_id', '!=', $enrollment->student_id)
                        ->exists();

                    if ($taken) {
                        $fail('NIS ini sudah dipakai siswa lain di sekolah ini.');
                    }
                },
            ],
            'nisn' => ['nullable', 'string', 'max:30', Rule::unique('students', 'nisn')->ignore($enrollment->student_id)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nama siswa', 'nis' => 'NIS', 'nisn' => 'NISN'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['nisn.unique' => 'NISN ini sudah terdaftar pada siswa lain.'];
    }
}
