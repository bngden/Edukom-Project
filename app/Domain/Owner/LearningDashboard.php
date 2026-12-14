<?php

namespace App\Domain\Owner;

use App\Domain\Readiness\ReadinessMonitor;
use App\Domain\Replacement\OwnerLeaveDecisions;
use App\Enums\FollowUpStatus;
use App\Enums\MeetingStatus;
use App\Enums\ObligationStatus;
use App\Enums\ReadinessStatus;
use App\Enums\ReportStatus;
use App\Enums\SubmissionStatus;
use App\Models\DocumentObligation;
use App\Models\FollowUp;
use App\Models\GroupMembership;
use App\Models\Meeting;
use App\Models\MeetingLessonPlan;
use App\Models\MeetingReport;
use App\Models\School;
use App\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard pemantauan pembelajaran Owner (OW-10). Hanya membaca; tidak ada data yang diubah.
 * Pertemuan dan laporan dihitung terpisah (AC-OW-10.2); siswa dihitung unik (AC-OW-10.3).
 */
class LearningDashboard
{
    public const FILTERS = ['from', 'to', 'school_id', 'program_id', 'group_id', 'tutor_id'];

    /**
     * @param  array{from?: ?string, to?: ?string, school_id?: ?int, program_id?: ?int, group_id?: ?int, tutor_id?: ?int}  $f
     * @return array<string, mixed>
     */
    public static function build(array $f): array
    {
        $meetings = self::meetings($f);
        $ids = (clone $meetings)->pluck('meetings.id');

        // Laporan terbaru per (Pertemuan, tentor); versi lama tidak dihitung ganda.
        $reports = MeetingReport::query()->whereIn('meeting_id', $ids)
            ->when(filled($f['tutor_id'] ?? null), fn (Builder $q) => $q->where('tutor_id', $f['tutor_id']))
            ->get(['id', 'meeting_id', 'tutor_id', 'version', 'status', 'result'])
            ->groupBy(fn ($r) => $r->meeting_id.'|'.$r->tutor_id)->map(fn ($g) => $g->sortByDesc('version')->first());

        $submitted = $reports->filter(fn ($r) => $r->status !== null);
        $assignedPairs = (int) DB::table('meeting_tutors')->whereIn('meeting_id', $ids)
            ->when(filled($f['tutor_id'] ?? null), fn ($q) => $q->where('tutor_id', $f['tutor_id']))->count();

        $planned = MeetingLessonPlan::query()->whereIn('meeting_id', $ids)->distinct()->count('meeting_id');
        $readiness = collect(ReadinessMonitor::rows(['school_id' => $f['school_id'] ?? null, 'date_from' => $f['from'] ?? null, 'date_to' => $f['to'] ?? null]))
            ->filter(fn ($r) => $ids->contains($r['meeting']->id))->groupBy(fn ($r) => $r['effective']->value)->map->count();

        return [
            'fetched_at' => now(),
            'schools' => School::query()->where('is_active', true)->when(filled($f['school_id'] ?? null), fn (Builder $q) => $q->whereKey($f['school_id']))->count(),
            'students' => self::students($f, $meetings),
            'groups' => (clone $meetings)->distinct()->count('meetings.learning_group_id'),
            'meetings' => $ids->count(),
            'reports' => $submitted->count(),
            'reports_held' => $submitted->where('result', 'held')->count(),
            'reports_not_held' => $submitted->where('result', 'not_held')->count(),
            'reports_verified' => $submitted->where('status', ReportStatus::Verified)->count(),
            'reports_pending' => $submitted->where('status', ReportStatus::Submitted)->count(),
            'reports_missing' => max(0, $assignedPairs - $submitted->count()),
            'lesson_plans' => ['filled' => $planned, 'total' => $ids->count()],
            'readiness' => collect(ReadinessStatus::cases())->mapWithKeys(fn ($s) => [$s->value => ['label' => $s->label(), 'count' => (int) ($readiness[$s->value] ?? 0)]])->all(),
            'documents' => self::documents($f),
            'escalated' => OwnerLeaveDecisions::escalatedQueue()->with('meeting.school:id,name', 'originalTutor:id,name')->get(),
            'follow_ups' => ['open' => FollowUp::query()->where('status', FollowUpStatus::Open)->count()],
        ];
    }

    /** @return Builder<Meeting> */
    private static function meetings(array $f): Builder
    {
        return Meeting::query()->where('meetings.status', '!=', MeetingStatus::Cancelled->value)
            ->when(filled($f['from'] ?? null), fn (Builder $q) => $q->whereDate('meetings.date', '>=', $f['from']))
            ->when(filled($f['to'] ?? null), fn (Builder $q) => $q->whereDate('meetings.date', '<=', $f['to']))
            ->when(filled($f['school_id'] ?? null), fn (Builder $q) => $q->where('meetings.school_id', $f['school_id']))
            ->when(filled($f['program_id'] ?? null), fn (Builder $q) => $q->where('meetings.program_id', $f['program_id']))
            ->when(filled($f['group_id'] ?? null), fn (Builder $q) => $q->where('meetings.learning_group_id', $f['group_id']))
            ->when(filled($f['tutor_id'] ?? null), fn (Builder $q) => $q->whereIn('meetings.id', DB::table('meeting_tutors')->where('tutor_id', $f['tutor_id'])->select('meeting_id')));
    }

    /** Siswa unik: dari kelompok pada Pertemuan terpilih bila ada penyaring program/kelompok/tentor, selain itu seluruh siswa aktif. */
    private static function students(array $f, Builder $meetings): int
    {
        if (filled($f['program_id'] ?? null) || filled($f['group_id'] ?? null) || filled($f['tutor_id'] ?? null)) {
            $groups = (clone $meetings)->select('meetings.learning_group_id');

            return GroupMembership::query()->whereIn('learning_group_id', $groups)->whereNull('ended_on')->distinct()->count('student_id');
        }

        return StudentEnrollment::query()->activeOn(today())
            ->when(filled($f['school_id'] ?? null), fn (Builder $q) => $q->where('school_id', $f['school_id']))->distinct()->count('student_id');
    }

    /**
     * Kelengkapan dokumen administrasi tentor per sekolah (AC-OW-10.4).
     *
     * @return array{schools: Collection<int, array<string, mixed>>, pending: Collection<int, array<string, mixed>>}
     */
    private static function documents(array $f): array
    {
        $obligations = DocumentObligation::query()->where('status', ObligationStatus::Active)
            ->when(filled($f['school_id'] ?? null), fn (Builder $q) => $q->where('school_id', $f['school_id']))
            ->when(filled($f['tutor_id'] ?? null), fn (Builder $q) => $q->where('tutor_id', $f['tutor_id']))
            ->with(['type:id,name', 'tutor:id,name', 'school:id,name', 'submissions' => fn ($q) => $q->orderByDesc('version')])->get();

        $rows = $obligations->map(function (DocumentObligation $o) {
            $latest = $o->submissions->whereNotIn('status', [SubmissionStatus::Superseded])->first();

            return ['school_id' => $o->school_id, 'school' => $o->school?->name ?? 'Tanpa sekolah', 'tutor' => $o->tutor?->name, 'type' => $o->type?->name, 'state' => $latest?->status?->value ?? 'none', 'label' => $latest?->status?->label() ?? 'Belum diunggah'];
        });

        return [
            'schools' => $rows->groupBy('school')->map(fn ($g, $name) => ['school' => $name, 'total' => $g->count(), 'verified' => $g->where('state', 'verified')->count()])->sortBy('school')->values(),
            'pending' => $rows->where('state', '!=', 'verified')->sortBy(['school', 'tutor'])->values(),
        ];
    }
}
