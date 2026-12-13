<?php

namespace App\Domain\Program;

use App\Enums\MeetingStatus;
use App\Enums\Semester;
use App\Models\Meeting;
use App\Models\MeetingReport;
use App\Models\ScheduleAgreement;
use App\Models\School;
use Illuminate\Support\Collection;

/**
 * Pemantauan target per kelompok × program × semester (AC-AD-03.4, 03.5). Baris = setiap pasangan kelompok dan
 * program pada kesepakatan versi terbaru; target = programs.planned_meetings; Terbit = Pertemuan berstatus Terbit
 * dari jadwal kesepakatan itu (Dibatalkan tidak dihitung). Terlaksana = Pertemuan dengan laporan Terlaksana dari tentor (TN-07).
 */
class ProgramTargets
{
    /**
     * Pasangan kelompok × program unik pada satu kesepakatan beserta targetnya. Dipakai juga oleh pratinjau
     * penerbitan (ScheduleBoard) agar susunan baris dan target keduanya sama.
     *
     * @return Collection<int, array{group_id: int, group: string, program_id: int, program: string, program_name: string, target: int}>
     */
    public static function rows(ScheduleAgreement $agreement): Collection
    {
        $agreement->loadMissing(['rows.program:id,code,name,planned_meetings', 'rows.group:id,name']);

        return $agreement->rows
            ->unique(fn ($r) => $r->learning_group_id.'|'.$r->program_id)
            ->map(fn ($r) => [
                'group_id' => $r->learning_group_id,
                'group' => (string) $r->group?->name,
                'program_id' => $r->program_id,
                'program' => (string) $r->program?->code,
                'program_name' => (string) $r->program?->name,
                'target' => (int) $r->program?->planned_meetings,
            ])
            ->values();
    }

    /**
     * @return array{agreement: ScheduleAgreement|null, schedule: array{id: int, status: string, status_label: string}|null, rows: list<array<string, mixed>>, unmet_count: int}
     */
    public static function forSchool(School $school, string $academicYear, Semester $semester): array
    {
        $agreement = ScheduleAgreement::query()
            ->where('school_id', $school->id)->where('academic_year', $academicYear)->where('semester', $semester)
            ->whereDoesntHave('supersededBy')
            ->with('schedule:id,schedule_agreement_id,status')
            ->latest('id')->first();

        if ($agreement === null) {
            return ['agreement' => null, 'schedule' => null, 'rows' => [], 'unmet_count' => 0];
        }

        $schedule = $agreement->schedule;
        $published = $schedule === null ? collect() : Meeting::query()
            ->where('schedule_id', $schedule->id)
            ->where('status', MeetingStatus::Published)
            ->selectRaw('learning_group_id, program_id, count(*) as total')
            ->groupBy('learning_group_id', 'program_id')
            ->get()
            ->mapWithKeys(fn ($m) => [$m->learning_group_id.'|'.$m->program_id => (int) $m->total]);

        // Terlaksana = Pertemuan dengan laporan Terlaksana terbaru yang belum diminta diperbaiki (AC-AD-03.4).
        $held = $schedule === null ? collect() : Meeting::query()
            ->where('schedule_id', $schedule->id)->where('status', MeetingStatus::Published)
            ->whereHas('reports', fn ($q) => $q->where('result', 'held')->where('status', '!=', 'needs_revision')
                ->whereIn('id', MeetingReport::query()->selectRaw('MAX(id)')->groupBy('meeting_id', 'tutor_id')))
            ->selectRaw('learning_group_id, program_id, count(*) as total')->groupBy('learning_group_id', 'program_id')->get()
            ->mapWithKeys(fn ($m) => [$m->learning_group_id.'|'.$m->program_id => (int) $m->total]);

        $rows = self::rows($agreement)->sortBy([['group', 'asc'], ['program', 'asc']])->values()->map(function (array $row) use ($published, $held) {
            $count = (int) ($published[$row['group_id'].'|'.$row['program_id']] ?? 0);

            return [
                ...$row,
                'published' => $count,
                'completed' => (int) ($held[$row['group_id'].'|'.$row['program_id']] ?? 0),
                'shortfall' => max(0, $row['target'] - $count),
                'unmet' => $count < $row['target'],
            ];
        })->all();

        return [
            'agreement' => $agreement,
            'schedule' => $schedule === null ? null : ['id' => $schedule->id, 'status' => $schedule->status->value, 'status_label' => $schedule->status->label()],
            'rows' => $rows,
            'unmet_count' => collect($rows)->where('unmet', true)->count(),
        ];
    }
}
