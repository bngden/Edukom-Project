<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

/** Bentuk isian laporan; aturan isian wajib dan waktu ada di TutorReports. */
class TentorReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === Role::Tentor;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'result' => ['nullable', 'string', 'in:held,not_held'],
            'not_held_category' => ['nullable', 'string', 'max:30'],
            'not_held_reason' => ['nullable', 'string', 'max:2000'],
            'attendance' => ['nullable', 'array', 'max:500'],
            'attendance.*' => ['nullable', 'string', 'in:present,permit,sick,absent'],
            'material' => ['nullable', 'string', 'max:5000'],
            'journal' => ['nullable', 'string', 'max:5000'],
            'confirm_all_absent' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['result' => 'hasil pelaksanaan', 'not_held_reason' => 'uraian penyebab', 'material' => 'materi', 'journal' => 'jurnal kegiatan', 'attendance.*' => 'status kehadiran'];
    }
}
