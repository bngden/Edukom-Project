<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\SetTutorDistanceRequest;
use App\Domain\Tutor\TutorDistances;
use App\Http\Requests\Web\CastsFormNumbers;
use App\Models\School;
use Illuminate\Validation\Validator;

class SetDistanceFormRequest extends SetTutorDistanceRequest
{
    use CastsFormNumbers;

    protected $errorBag = 'distance';

    /**
     * Jarak diisi manual wajib beralasan, dan jarak tempuh jalan tidak boleh lebih kecil
     * dari jarak garis lurus (dihitung dari koordinat tentor dan sekolah).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_replace(parent::rules(), [
            'note' => ['required', 'string', 'min:3', 'max:255'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required' => 'Alasan pengisian jarak manual wajib diisi.',
            'note.min' => 'Alasan pengisian jarak manual terlalu singkat.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $school = School::query()->find($this->input('school_id'));
            $tutor = $this->route('tutor');
            $straight = $school && $tutor ? TutorDistances::straightLineKm($tutor, $school) : null;

            if ($straight !== null && (float) $this->input('km') < $straight) {
                $validator->errors()->add('km', 'Jarak tempuh jalan ('
                    .str_replace('.', ',', (string) round((float) $this->input('km'), 1)).' km) tidak boleh lebih kecil dari jarak garis lurus ('
                    .str_replace('.', ',', (string) $straight).' km). Periksa kembali angka yang diisi.');
            }
        }];
    }

    protected function prepareForValidation(): void
    {
        $this->castNumbers(['school_id']);

        // Form Indonesia mengirim desimal dengan koma.
        if (is_string($km = $this->input('km'))) {
            $this->merge(['km' => str_replace(',', '.', $km)]);
        }
    }
}
