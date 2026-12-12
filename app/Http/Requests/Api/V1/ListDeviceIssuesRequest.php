<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\IssueReportStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListDeviceIssuesRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(IssueReportStatus::class)],
            'school_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'priority' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['device_id' => 'perangkat', 'category_id' => 'kategori', 'description' => 'uraian', 'photo' => 'foto', 'reason' => 'alasan', 'note' => 'catatan'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['photo.mimes' => 'Foto harus JPG atau PNG.', 'photo.max' => 'Foto maksimal 5 MB.'];
    }
}
