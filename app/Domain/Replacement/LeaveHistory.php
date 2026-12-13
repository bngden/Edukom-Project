<?php

namespace App\Domain\Replacement;

use App\Enums\ReplacementStatus;
use App\Models\LeaveRequest;
use App\Models\ReplacementCase;
use App\Models\Tutor;

/**
 * Riwayat izin dan penggantian milik satu Tentor (TN-13): izin saya, Pertemuan saya yang digantikan, dan yang saya gantikan.
 */
class LeaveHistory
{
    /** @return array{leaves: list<array<string, mixed>>, replaced: list<array<string, mixed>>, substituting: list<array<string, mixed>>} */
    public static function for(Tutor $tutor): array
    {
        $leaves = LeaveRequest::query()->with(['cases.meeting.school:id,name', 'cases.candidate:id,name'])->where('tutor_id', $tutor->id)->orderByDesc('id')->limit(100)->get()
            ->map(function ($l) {
                return LeaveRequests::resource($l) + ['cases_detail' => $l->cases->map(fn ($c) => ['case_id' => $c->id, 'replacement' => $c->status === ReplacementStatus::Approved ? $c->candidate?->name : null])->all()];
            })->all();

        return ['leaves' => $leaves, 'replaced' => self::cases($tutor, 'original'), 'substituting' => self::cases($tutor, 'candidate')];
    }

    /** @return list<array<string, mixed>> */
    private static function cases(Tutor $tutor, string $as): array
    {
        $q = ReplacementCase::query()->with(['meeting.school:id,name', 'originalTutor:id,name', 'candidate:id,name'])->where('status', ReplacementStatus::Approved->value);
        $q = $as === 'original' ? $q->where('original_tutor_id', $tutor->id) : $q->where('candidate_tutor_id', $tutor->id);

        return $q->get()->sortByDesc(fn ($c) => $c->meeting->date)->take(100)->map(fn ($c) => ['case_id' => $c->id, 'date' => $c->meeting->date->toDateString(), 'time' => substr((string) $c->meeting->starts_at, 0, 5).'–'.substr((string) $c->meeting->ends_at, 0, 5),
            'school' => $c->meeting->school->name, 'kind' => $c->replacement_kind?->value, 'with' => $as === 'original' ? $c->candidate?->name : $c->originalTutor->name, 'is_urgent' => (bool) $c->is_urgent])->values()->all();
    }
}
