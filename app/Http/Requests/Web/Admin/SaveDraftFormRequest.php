<?php

namespace App\Http\Requests\Web\Admin;

use App\Http\Requests\Api\V1\SaveGroupDraftRequest;

/**
 * Form HTML mengirim satu pilihan kelompok per siswa: placement[student_id] = learning_group_id atau kosong.
 * Diubah ke bentuk API: placements = [{student_id, learning_group_id}].
 */
class SaveDraftFormRequest extends SaveGroupDraftRequest
{
    protected $errorBag = 'draft';

    protected function prepareForValidation(): void
    {
        $this->merge(['placements' => collect((array) $this->input('placement', []))
            ->map(fn ($group, $student) => ['student_id' => (int) $student, 'learning_group_id' => filled($group) ? (int) $group : null])
            ->values()
            ->all()]);
    }
}
