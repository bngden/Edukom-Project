<?php

namespace App\Domain\Tutor;

use App\Domain\Reporting\ReportExports;
use App\Models\Meeting;
use App\Models\MeetingReport;
use App\Models\Tutor;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Jadwal mengajar milik Tentor (AC-TN-02.1–02.4): hanya Pertemuan Terbit dengan Penugasan Sah atas namanya.
 * Tentor Pengganti melihat Pertemuan yang digantikan; tentor asal tidak lagi melihatnya.
 */
class TutorSchedule
{
    /**
     * @return Collection<int, Meeting>
     */
    public static function meetings(Tutor $tutor, ?CarbonInterface $from = null, ?CarbonInterface $to = null): Collection
    {
        return self::query($tutor, $from, $to)->get();
    }

    /**
     * @return Builder<Meeting>
     */
    private static function query(Tutor $tutor, ?CarbonInterface $from, ?CarbonInterface $to): Builder
    {
        return CurrentTutor::meetings($tutor)
            ->with(['school:id,name', 'group:id,name', 'program:id,name', 'schedule:id,academic_year,semester', 'tutors.tutor:id,name'])
            ->when($from, fn (Builder $q) => $q->whereDate('date', '>=', $from->toDateString()))
            ->when($to, fn (Builder $q) => $q->whereDate('date', '<=', $to->toDateString()))
            ->orderBy('date')->orderBy('starts_at')->orderBy('id');
    }

    /**
     * Satu Pertemuan milik tentor ini beserta status pekerjaannya; milik orang lain 404.
     *
     * @return array<string, mixed>
     */
    public static function detail(Tutor $tutor, int|string $id): array
    {
        $meeting = self::query($tutor, null, null)->whereKey($id)->firstOrFail();

        return self::payload($tutor, collect([$meeting]))[0];
    }

    /**
     * @param  Collection<int, Meeting>  $meetings
     * @return list<array<string, mixed>>
     */
    public static function payload(Tutor $tutor, Collection $meetings): array
    {
        $ids = $meetings->pluck('id');
        $reports = MeetingReport::query()->where('tutor_id', $tutor->id)->whereIn('meeting_id', $ids)->orderBy('version')->get()->groupBy('meeting_id')->map->last();
        $activities = DB::table('assessment_activity_meetings as am')
            ->join('assessment_activities as a', 'a.id', '=', 'am.assessment_activity_id')
            ->whereIn('am.meeting_id', $ids)->where('a.is_active', true)
            ->get(['am.meeting_id', 'a.id', 'a.name', 'a.kind', 'a.is_required'])->groupBy('meeting_id');

        return $meetings->map(fn (Meeting $m) => [
            'id' => $m->id,
            'date' => $m->date->toDateString(),
            'starts_at' => substr((string) $m->starts_at, 0, 5),
            'ends_at' => substr((string) $m->ends_at, 0, 5),
            'school' => ['id' => $m->school_id, 'name' => $m->school->name],
            'program' => $m->program->name,
            'group' => $m->group->name,
            'period' => $m->schedule->academic_year.' · '.$m->schedule->semester->label(),
            'co_tutors' => $m->tutors->where('tutor_id', '!=', $tutor->id)->where('is_valid_assignment', true)->map(fn ($mt) => ['id' => $mt->tutor_id, 'name' => $mt->tutor->name])->values()->all(),
            'report_status' => $reports->get($m->id)?->status->value,
            'report_status_label' => $reports->get($m->id)?->status->label() ?? 'Belum dibuat',
            // Materi rencana dibangun di TN-03; sampai saat itu statusnya belum tersedia.
            'material_status' => null,
            'material_status_label' => 'Belum tersedia',
            'assessment_activities' => collect($activities->get($m->id, []))->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'is_required' => (bool) $a->is_required])->values()->all(),
        ])->values()->all();
    }

    /**
     * Jadwal resmi per sekolah dan semester beserta jumlah minggu efektif (AC-TN-02.4).
     * Minggu efektif = minggu kalender yang memuat paling sedikit satu Pertemuan Terbit tentor ini.
     *
     * @return array{title: string, filters: list<array{0: string, 1: string}>, exporter: string, at: string, headers: list<string>, rows: list<list<string|int>>, effective_weeks: int}
     */
    public static function officialDocument(Tutor $tutor, int $schoolId, string $academicYear, string $semester): array
    {
        $meetings = self::query($tutor, null, null)
            ->where('school_id', $schoolId)
            ->whereHas('schedule', fn (Builder $q) => $q->where('academic_year', $academicYear)->where('semester', $semester))
            ->get();

        abort_if($meetings->isEmpty(), 404);

        $weeks = $meetings->map(fn (Meeting $m) => $m->date->startOfWeek()->toDateString())->unique()->count();
        $first = $meetings->first();

        return [
            'title' => 'Jadwal Mengajar Resmi',
            'filters' => [['Tentor', $tutor->name], ['Sekolah', $first->school->name], ['Periode', $first->schedule->academic_year.' · '.$first->schedule->semester->label()],
                ['Jumlah Pertemuan', (string) $meetings->count()], ['Minggu efektif', (string) $weeks]],
            'exporter' => $tutor->name,
            'at' => now()->format('d/m/Y H:i'),
            'headers' => ['Tanggal', 'Hari', 'Jam', 'Program', 'Kelompok', 'Rekan'],
            'rows' => $meetings->map(fn (Meeting $m) => [
                $m->date->format('d/m/Y'), $m->date->translatedFormat('l'), substr((string) $m->starts_at, 0, 5).'–'.substr((string) $m->ends_at, 0, 5),
                $m->program->name, $m->group->name,
                $m->tutors->where('tutor_id', '!=', $tutor->id)->where('is_valid_assignment', true)->map(fn ($mt) => $mt->tutor->name)->join(', ') ?: '—',
            ])->all(),
            'effective_weeks' => $weeks,
        ];
    }

    /** Pilihan sekolah + semester yang punya jadwal untuk tentor ini. @return list<array{school_id: int, school: string, academic_year: string, semester: string, semester_label: string}> */
    public static function periods(Tutor $tutor): array
    {
        return self::query($tutor, null, null)->get()
            ->map(fn (Meeting $m) => ['school_id' => $m->school_id, 'school' => $m->school->name, 'academic_year' => $m->schedule->academic_year, 'semester' => $m->schedule->semester->value, 'semester_label' => $m->schedule->semester->label()])
            ->unique(fn ($p) => $p['school_id'].'|'.$p['academic_year'].'|'.$p['semester'])->values()->all();
    }

    public static function csv(array $doc): string
    {
        $h = fopen('php://temp', 'w+');
        fwrite($h, "\xEF\xBB\xBF");
        foreach (ReportExports::csvLines($doc) as $l) {
            fputcsv($h, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v, $l), ';');
        }
        rewind($h);

        return (string) stream_get_contents($h);
    }
}
