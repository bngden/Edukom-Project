<?php

namespace App\Domain\Reporting;

use App\Domain\Policy\PolicyParameters;
use App\Enums\MeetingStatus;
use App\Models\DocumentObligation;
use App\Models\GroupMembership;
use App\Models\LearningGroup;
use App\Models\Meeting;
use App\Models\MeetingNotHeld;
use App\Models\MeetingReport;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use App\Models\Tutor;
use App\Models\User;

/**
 * Isi empat laporan rinci Admin (AD-35): peserta, jadwal, realisasi Pertemuan, kelengkapan dokumen tentor.
 * Setiap laporan menghasilkan judul kolom dan baris; penyaring yang tidak relevan untuk suatu laporan diabaikan.
 */
class ReportCatalog
{
    public const TYPES = [
        'participants' => 'Laporan Peserta',
        'schedule' => 'Laporan Jadwal',
        'realization' => 'Laporan Realisasi Pertemuan',
        'documents' => 'Laporan Kelengkapan Dokumen Tentor',
    ];

    /**
     * @param  array<string, mixed>  $f  from, to, school_id, class_id, group_id, tutor_id, status, academic_year
     * @return array{headers: list<string>, rows: list<list<string|int>>}
     */
    public static function build(string $type, array $f): array
    {
        return match ($type) {
            'participants' => self::participants($f),
            'schedule' => self::schedule($f),
            'realization' => self::realization($f),
            'documents' => self::documents($f),
        };
    }

    /** Penyaring yang dipakai (untuk ditulis pada ekspor). @return list<array{0: string, 1: string}> */
    public static function filterLines(array $f): array
    {
        $names = [
            'school_id' => fn ($v) => ['Sekolah', School::query()->find($v)?->name ?? (string) $v],
            'class_id' => fn ($v) => ['Kelas', SchoolClass::query()->find($v)?->name ?? (string) $v],
            'group_id' => fn ($v) => ['Kelompok', LearningGroup::query()->find($v)?->name ?? (string) $v],
            'tutor_id' => fn ($v) => ['Tentor', Tutor::query()->find($v)?->name ?? (string) $v],
            'academic_year' => fn ($v) => ['Tahun ajaran', (string) $v],
            'status' => fn ($v) => ['Status', (string) $v],
        ];
        $out = [['Periode', ($f['from'] ?? null ?: 'awal').' s.d. '.($f['to'] ?? null ?: 'akhir')]];

        foreach ($names as $key => $fn) {
            if (filled($f[$key] ?? null)) {
                $out[] = $fn($f[$key]);
            }
        }

        return $out;
    }

    private static function participants(array $f): array
    {
        $rows = StudentEnrollment::query()->with(['student', 'school:id,name', 'schoolClass:id,name'])
            ->when(filled($f['school_id'] ?? null), fn ($q) => $q->where('school_id', $f['school_id']))
            ->when(filled($f['class_id'] ?? null), fn ($q) => $q->where('school_class_id', $f['class_id']))
            ->when(filled($f['academic_year'] ?? null), fn ($q) => $q->where('academic_year', $f['academic_year']))
            ->when(filled($f['status'] ?? null), fn ($q) => $q->where('status', $f['status']))
            ->when(filled($f['from'] ?? null), fn ($q) => $q->whereDate('started_on', '>=', $f['from']))
            ->when(filled($f['to'] ?? null), fn ($q) => $q->whereDate('started_on', '<=', $f['to']))
            ->when(filled($f['group_id'] ?? null), fn ($q) => $q->whereIn('student_id', GroupMembership::query()->where('learning_group_id', $f['group_id'])->whereNull('ended_on')->select('student_id')))
            ->orderBy('school_id')->orderBy('school_class_id')->orderBy('id')->get();

        $groups = GroupMembership::query()->whereNull('ended_on')->whereIn('student_id', $rows->pluck('student_id'))->with('group:id,name')->get()->keyBy('student_id');

        return ['headers' => ['Sekolah', 'Tahun ajaran', 'Kelas', 'Kelompok', 'Nama siswa', 'NIS', 'NISN', 'Status'],
            'rows' => $rows->map(fn (StudentEnrollment $e) => [
                $e->school->name, $e->academic_year, $e->schoolClass->name, (string) ($groups[$e->student_id]->group->name ?? ''),
                $e->student->name, (string) ($e->nis ?? $e->student->nis), (string) $e->student->nisn, self::label($e->status),
            ])->all()];
    }

    private static function meetings(array $f)
    {
        return Meeting::query()->with(['school:id,name', 'program:id,name', 'group:id,name', 'tutors.tutor:id,name'])
            ->when(filled($f['school_id'] ?? null), fn ($q) => $q->where('school_id', $f['school_id']))
            ->when(filled($f['group_id'] ?? null), fn ($q) => $q->where('learning_group_id', $f['group_id']))
            ->when(filled($f['from'] ?? null), fn ($q) => $q->whereDate('date', '>=', $f['from']))
            ->when(filled($f['to'] ?? null), fn ($q) => $q->whereDate('date', '<=', $f['to']))
            ->when(filled($f['tutor_id'] ?? null), fn ($q) => $q->whereHas('tutors', fn ($t) => $t->where('tutor_id', $f['tutor_id'])))
            ->orderBy('date')->orderBy('starts_at')->orderBy('id');
    }

    private static function schedule(array $f): array
    {
        $publishers = User::query()->pluck('name', 'id');
        $rows = self::meetings($f)->when(filled($f['status'] ?? null), fn ($q) => $q->where('status', $f['status']))->get();

        return ['headers' => ['Sekolah', 'Program', 'Kelompok', 'Tentor', 'Tanggal', 'Jam', 'Status', 'Penerbit jadwal'],
            'rows' => $rows->map(fn (Meeting $m) => [
                $m->school->name, $m->program->name, $m->group->name, $m->tutors->map(fn ($t) => $t->tutor?->name)->filter()->join(', '),
                $m->date->toDateString(), $m->timeLabel(), $m->status->label(), (string) ($publishers[$m->published_by] ?? ''),
            ])->all()];
    }

    private static function realization(array $f): array
    {
        $meetings = self::meetings($f)->where('status', MeetingStatus::Published)->get();
        $reports = MeetingReport::query()->with('review.reviewer:id,name')->whereIn('meeting_id', $meetings->pluck('id'))
            ->whereIn('id', MeetingReport::query()->selectRaw('MAX(id)')->groupBy('meeting_id', 'tutor_id'))->get()->keyBy(fn ($r) => $r->meeting_id.'|'.$r->tutor_id);
        $notHeld = MeetingNotHeld::query()->whereIn('meeting_id', $meetings->pluck('id'))->get()->keyBy(fn ($r) => $r->meeting_id.'|'.$r->tutor_id);
        $hours = (int) (app(PolicyParameters::class)->getOrNull('meeting_report_deadline_hours') ?? 48);
        $out = [];

        foreach ($meetings as $m) {
            foreach ($m->tutors as $mt) {
                if (filled($f['tutor_id'] ?? null) && (int) $mt->tutor_id !== (int) $f['tutor_id']) {
                    continue;
                }

                $key = $m->id.'|'.$mt->tutor_id;
                $report = $reports[$key] ?? null;
                $status = $report?->status->value ?? 'none';

                if (filled($f['status'] ?? null) && $f['status'] !== $status) {
                    continue;
                }

                $snap = $report?->snapshot ?? [];
                $deadline = $m->date->setTimeFromTimeString((string) $m->ends_at)->addHours($hours);
                $late = $report && $report->submitted_at->gt($deadline) ? 'Terlambat '.(int) ceil($deadline->diffInHours($report->submitted_at)).' jam' : '';

                $out[] = [
                    $m->school->name, $m->group->name, $m->date->toDateString().' '.$m->timeLabel(), (string) $mt->tutor?->name,
                    isset($notHeld[$key]) ? 'Tidak terlaksana: '.$notHeld[$key]->category->label() : (string) ($snap['result'] ?? $snap['outcome'] ?? ($report ? 'Terlaksana' : '')),
                    $report ? $report->status->label() : 'Belum dikirim', $late, (string) ($report?->review?->reviewer?->name ?? ''),
                    $report ? (int) ($snap['attendance']['hadir'] ?? 0) : '',
                ];
            }
        }

        return ['headers' => ['Sekolah', 'Kelompok', 'Pertemuan', 'Tentor', 'Hasil pelaksanaan', 'Status laporan', 'Keterlambatan', 'Pemeriksa', 'Siswa hadir'], 'rows' => $out];
    }

    private static function documents(array $f): array
    {
        $rows = DocumentObligation::query()->with(['type:id,name', 'tutor:id,name', 'school:id,name', 'program:id,name', 'submissions'])
            ->when(filled($f['school_id'] ?? null), fn ($q) => $q->where('school_id', $f['school_id']))
            ->when(filled($f['tutor_id'] ?? null), fn ($q) => $q->where('tutor_id', $f['tutor_id']))
            ->when(filled($f['academic_year'] ?? null), fn ($q) => $q->where('academic_year', $f['academic_year']))
            ->when(filled($f['from'] ?? null), fn ($q) => $q->whereDate('due_date', '>=', $f['from']))
            ->when(filled($f['to'] ?? null), fn ($q) => $q->whereDate('due_date', '<=', $f['to']))
            ->orderBy('due_date')->orderBy('id')->get();

        $out = [];

        foreach ($rows as $o) {
            $first = $o->submissions->sortBy('version')->first();
            $latest = $o->submissions->sortByDesc('version')->first();
            $status = $latest?->status ?? 'missing';
            $status = is_object($status) ? $status->value : $status;

            if (filled($f['status'] ?? null) && $f['status'] !== $status) {
                continue;
            }

            $note = $first
                ? ($first->submitted_at->toDateString() > $o->due_date->toDateString() ? 'Terlambat '.$o->due_date->diffInDays($first->submitted_at->startOfDay()).' hari' : '')
                : (today()->gt($o->due_date) ? 'Belum diunggah, lewat tenggat' : '');

            $out[] = [
                $o->tutor->name, $o->type->name, $o->academic_year.($o->semester ? ' '.$o->semester->value : ''), $o->program?->name ?? $o->school->name,
                $o->due_date->toDateString(), ['missing' => 'Belum diunggah', 'submitted' => 'Menunggu pemeriksaan', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak', 'needs_revision' => 'Perlu revisi'][$status] ?? $status,
                $first?->submitted_at->format('Y-m-d H:i') ?? '', $note,
            ];
        }

        return ['headers' => ['Tentor', 'Jenis dokumen', 'Periode', 'Cakupan', 'Tenggat', 'Status', 'Unggah pertama', 'Keterangan keterlambatan'], 'rows' => $out];
    }

    private static function label(mixed $v): string
    {
        return is_object($v) && method_exists($v, 'label') ? $v->label() : (string) (is_object($v) ? $v->value : $v);
    }
}
