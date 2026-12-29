<?php

namespace App\Domain\Students;

use App\Enums\MeetingStatus;
use App\Models\Meeting;
use App\Models\StudentPortfolio;
use App\Models\StudentScore;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Pemantauan Admin atas nilai mingguan dan portofolio, per kelompok. Isian muncul otomatis dari jadwal terbit.
 */
class GradeMonitor
{
    /** @return list<CarbonImmutable> Senin tiap pekan yang punya Pertemuan terbit (paling lama ke terbaru). */
    public static function weeks(?int $schoolId = null): array
    {
        return Meeting::query()->where('status', MeetingStatus::Published->value)->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->pluck('date')->map(fn ($d) => StudentGrades::weekStart($d))->unique(fn ($d) => $d->toDateString())->sortBy(fn ($d) => $d->timestamp)->values()->all();
    }

    public static function defaultWeek(array $weeks): ?CarbonImmutable
    {
        if ($weeks === []) {
            return null;
        }
        $now = StudentGrades::weekStart(now());
        $past = collect($weeks)->filter(fn ($w) => $w->lte($now));

        return $past->isNotEmpty() ? $past->last() : $weeks[0];
    }

    /**
     * Satu baris per sekolah, kelompok, modul, dan tentor yang mengajar pada pekan itu.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function rows(CarbonImmutable $week, ?int $schoolId = null): Collection
    {
        $meetings = Meeting::query()->with(['school:id,name', 'group', 'program:id,name,code', 'tutors' => fn ($q) => $q->where('is_valid_assignment', true), 'tutors.tutor:id,name'])
            ->where('status', MeetingStatus::Published->value)->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->whereBetween('date', [$week->toDateString(), $week->addDays(6)->toDateString()])->get();
        $monthFrom = $week->startOfMonth();

        $rows = collect();
        foreach ($meetings as $m) {
            foreach ($m->tutors as $mt) {
                if ($mt->tutor === null) {
                    continue;
                }
                $key = "{$m->school_id}-{$m->learning_group_id}-{$m->program_id}-{$mt->tutor_id}";
                if ($rows->has($key)) {
                    continue;
                }
                $members = StudentGrades::students($m->learning_group_id, $week);
                $ids = $members->pluck('id');
                $scored = StudentScore::query()->where(['learning_group_id' => $m->learning_group_id, 'program_id' => $m->program_id, 'tutor_id' => $mt->tutor_id, 'kind' => 'weekly'])
                    ->whereDate('week_start', $week->toDateString())->where(fn ($q) => $q->whereNotNull('theory_score')->orWhereNotNull('practical_score'))
                    ->whereIn('student_id', $ids)->distinct()->count('student_id');
                $port = StudentPortfolio::query()->where('learning_group_id', $m->learning_group_id)->where('tutor_id', $mt->tutor_id)
                    ->whereDate('month', $monthFrom->toDateString())->whereIn('student_id', $ids)->distinct()->count('student_id');
                $rows->put($key, [
                    'school' => $m->school->name, 'group_id' => $m->learning_group_id, 'group' => $m->group->label(), 'program_id' => $m->program_id,
                    'program' => $m->program->code ?: $m->program->name, 'tutor_id' => $mt->tutor_id, 'tutor' => $mt->tutor->name, 'total' => $ids->count(),
                    'scored' => $scored, 'portfolio' => $port,
                ]);
            }
        }

        return $rows->sortBy(fn ($r) => $r['school'].$r['group'].$r['tutor'])->values();
    }

    /** @return array{students: list<array<string,mixed>>} nilai satu pekan per siswa (teori, praktik, catatan, portofolio bulan itu). */
    public static function detail(int $groupId, int $programId, int $tutorId, CarbonImmutable $week): array
    {
        $members = StudentGrades::students($groupId, $week);
        $scores = StudentScore::query()->where(['learning_group_id' => $groupId, 'program_id' => $programId, 'tutor_id' => $tutorId, 'kind' => 'weekly'])
            ->whereDate('week_start', $week->toDateString())->get()->keyBy('student_id');
        $port = StudentPortfolio::query()->where('learning_group_id', $groupId)->where('tutor_id', $tutorId)
            ->whereDate('month', $week->startOfMonth()->toDateString())->get()->groupBy('student_id');

        return ['students' => $members->map(fn ($s) => [
            'id' => $s->id, 'name' => $s->name, 'theory' => $scores[$s->id]->theory_score ?? null, 'practical' => $scores[$s->id]->practical_score ?? null,
            'note' => $scores[$s->id]->note ?? null, 'portfolios' => $port->get($s->id, collect()),
        ])->all()];
    }
}
