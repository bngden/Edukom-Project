<?php

namespace App\Http\Requests\Api\V1;

use App\Domain\Reporting\ReportCatalog;
use App\Domain\Reporting\ReportExports;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'school_id' => ['nullable', 'integer', 'exists:schools,id'],
            'class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'group_id' => ['nullable', 'integer', 'exists:learning_groups,id'],
            'tutor_id' => ['nullable', 'integer', 'exists:tutors,id'],
            'status' => ['nullable', 'string', 'max:30'],
            'academic_year' => ['nullable', 'regex:/^\d{4}\/\d{4}$/'],
            'format' => ['nullable', Rule::in(['csv', 'print'])],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['from' => 'tanggal awal', 'to' => 'tanggal akhir', 'school_id' => 'sekolah', 'class_id' => 'kelas', 'group_id' => 'kelompok', 'tutor_id' => 'tentor', 'academic_year' => 'tahun ajaran', 'format' => 'format'];
    }

    /** Hanya penyaring (tanpa format). @return array<string, mixed> */
    public function filters(): array
    {
        return array_filter(collect($this->validated())->only(ReportExports::FILTERS)->all(), fn ($v) => filled($v));
    }

    public function reportType(): string
    {
        $type = (string) $this->route('type');
        abort_unless(array_key_exists($type, ReportCatalog::TYPES), 404);

        return $type;
    }
}
