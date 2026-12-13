<?php

namespace App\Http\Requests\Api\V1;

use App\Domain\Attendance\Attendances;
use App\Enums\AttendanceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListAttendancesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date'],
            'school_id' => ['nullable', 'integer'],
            'tutor_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(AttendanceStatus::class)],
            'flag' => ['nullable', Rule::in(array_keys(Attendances::FLAGS))],
        ];
    }
}
