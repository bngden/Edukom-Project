<?php

namespace App\Domain\Reporting;

use App\Domain\Policy\PolicyParameters;
use App\Domain\Students\StudentGrades;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\MeetingStatus;
use App\Enums\ReportStatus;
use App\Enums\Semester;
use App\Models\AssessmentEntry;
use App\Models\Attendance;
use App\Models\DocumentObligation;
use App\Models\GroupMembership;
use App\Models\LearningGroup;
use App\Models\Meeting;
use App\Models\MeetingNotHeld;
use App\Models\MeetingReport;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentPortfolio;
use App\Models\Tutor;
use App\Models\User;
use Carbon\CarbonImmutable;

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
        'student_attendance' => 'Rekap Absen Siswa',
        'scores' => 'Rekap Nilai Siswa',
        'portfolio_recap' => 'Rekap Portofolio Siswa',
        'portfolios' => 'Portofolio Siswa',
        'tutor_presence' => 'Rekap Presensi Tentor',
    ];

    private const DOCUMENT_STATUSES = ['missing' => 'Belum diunggah', 'submitted' => 'Menunggu pemeriksaan', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak', 'needs_revision' => 'Perlu revisi'];

    private const RESULTS = ['held' => 'Terlaksana', 'not_held' => 'Tidak terlaksana'];

    /**
     * Pilihan penyaring Status per jenis laporan: kode => label Indonesia.
     *
     * @return array<string, string>
     */
    public static function statusOptions(string $type): array
    {
        return match ($type) {
            'participants' => collect(EnrollmentStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all(),
            'schedule' => collect(MeetingStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all(),
            'realization' => ['none' => 'Belum dikirim'] + collect(ReportStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all(),
            'documents' => self::DOCUMENT_STATUSES,
            'tutor_presence' => collect(AttendanceStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all(),
            default => [],
        };
    }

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
            'student_attendance' => self::studentAttendance($f),
            'scores' => self::scores($f),
            'portfolio_recap' => self::portfolioRecap($f),
            'portfolios' => self::portfolios($f),
            'tutor_presence' => self::tutorPresence($f),
        };
    }

    /** Penyaring yang dipakai (untuk ditulis pada ekspor). @return list<array{0: string, 1: string}> */
    public static function filterLines(array $f): array
    {
        $names = [
            'school_id' => fn ($v) => ['Sekolah', School::query()->find($v)?->name ?? (string) $v],
            'class_id' => fn ($v) => ['Kelas', SchoolClass::query()->find($v)?->name ?? (string) $v],
            'group_id' => fn ($v) => ['Kelompok', LearningGroup::query()->find($v)?->label() ?? (string) $v],
            'tutor_id' => fn ($v) => ['Tentor', Tutor::query()->find($v)?->name ?? (string) $v],
            'academic_year' => fn ($v) => ['Tahun ajaran', (string) $v],
            'status' => fn ($v) => ['Status', (string) $v],  // diganti label di bawah
        ];
        $out = [['Periode', ($f['from'] ?? null ?: 'awal').' s.d. '.($f['to'] ?? null ?: 'akhir')]];

        foreach ($names as $key => $fn) {
            if (filled($f[$key] ?? null)) {
                $out[] = $fn($f[$key]);
            }
        }
        if (filled($f['status'] ?? null)) {
            $all = collect(array_keys(self::TYPES))->flatMap(fn ($t) => self::statusOptions($t))->all();
            $out = collect($out)->map(fn ($l) => $l[0] === 'Status' ? ['Status', $all[$f['status']] ?? (string) $f['status']] : $l)->all();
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

        return ['headers' => ['Sekolah', 'Tahun ajaran', 'Kelas', 'Kelompok', 'Nama siswa', 'Status'],
            'rows' => $rows->map(fn (StudentEnrollment $e) => [
                $e->school->name, $e->academic_year, $e->schoolClass->name, (string) ($groups[$e->student_id]->group?->label() ?? ''),
                $e->student->name, self::label($e->status),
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
                $m->school->name, $m->program->name, $m->group->label(), $m->tutors->map(fn ($t) => $t->tutor?->name)->filter()->join(', '),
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
                    $m->school->name, $m->group->label(), $m->date->translatedFormat('d M Y').' '.$m->timeLabel(), (string) $mt->tutor?->name,
                    isset($notHeld[$key]) ? 'Tidak terlaksana: '.$notHeld[$key]->category->label() : self::resultLabel($snap, (bool) $report),
                    $report ? $report->status->label() : 'Belum dikirim', $late, (string) ($report?->review?->reviewer?->name ?? ''),
                    $report ? self::presentCount($snap['attendance'] ?? []) : '',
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
                $o->tutor->name, $o->type->name, $o->academic_year.($o->semester ? ' '.$o->semester->label() : ''), $o->school->name.($o->program ? ' — '.$o->program->name : ''),
                $o->due_date->translatedFormat('d F Y'), self::DOCUMENT_STATUSES[$status] ?? $status,
                $first?->submitted_at->translatedFormat('d M Y H:i') ?? '', $note,
            ];
        }

        return ['headers' => ['Tentor', 'Jenis dokumen', 'Periode', 'Cakupan', 'Tenggat', 'Status', 'Unggah pertama', 'Keterangan keterlambatan'], 'rows' => $out];
    }

    /**
     * Rekap Absen Siswa: satu baris per siswa, satu kolom per tanggal Pertemuan terbit (laporan terkirim terakhir),
     * sel "." hadir, S sakit, I izin, A tanpa keterangan, lalu jumlah S/I/A.
     */
    private static function studentAttendance(array $f): array
    {
        $meetings = self::meetings($f)->where('status', MeetingStatus::Published)->get();
        $reports = MeetingReport::query()->whereIn('meeting_id', $meetings->pluck('id'))
            ->whereIn('id', MeetingReport::query()->selectRaw('MAX(id)')->groupBy('meeting_id'))->get()->keyBy('meeting_id');
        $meetings = $meetings->filter(fn ($m) => isset($reports[$m->id]))->values();
        $mark = ['present' => '.', 'sick' => 'S', 'permit' => 'I', 'absent' => 'A'];
        $dates = $meetings->map(fn ($m) => $m->date->toDateString())->unique()->sort()->values();
        $byStudent = [];

        foreach ($meetings as $m) {
            foreach (($reports[$m->id]->snapshot['attendance'] ?? []) as $sid => $v) {
                if (isset($mark[$v])) {
                    $byStudent[(int) $sid][$m->date->toDateString()] = $v;
                }
            }
        }

        $names = Student::query()->whereIn('id', array_keys($byStudent))->orderBy('name')->pluck('name', 'id');
        $rows = [];

        foreach ($names as $sid => $name) {
            $cells = $dates->map(fn ($d) => isset($byStudent[$sid][$d]) ? $mark[$byStudent[$sid][$d]] : '')->all();
            $count = collect($byStudent[$sid]);
            $rows[] = [$name, ...$cells, $count->filter(fn ($v) => $v === 'sick')->count(), $count->filter(fn ($v) => $v === 'permit')->count(), $count->filter(fn ($v) => $v === 'absent')->count()];
        }

        return ['headers' => ['Nama', ...$dates->map(fn ($d) => substr($d, 8, 2).'/'.substr($d, 5, 2))->all(), 'S', 'I', 'A'], 'rows' => $rows];
    }

    /** Rekap Nilai Siswa: satu kolom per kegiatan penilaian berskor, ditambah rata-rata per siswa. */
    /**
     * Tahun ajaran dan semester laporan nilai/portofolio: dari penyaring Tahun ajaran dan tanggal Dari, bila kosong dari hari ini.
     *
     * @return array{0: string, 1: Semester}
     */
    private static function term(array $f): array
    {
        $ref = filled($f['from'] ?? null) ? CarbonImmutable::parse($f['from']) : CarbonImmutable::today();
        $semester = $ref->month >= 7 ? Semester::Odd : Semester::Even;
        $year = filled($f['academic_year'] ?? null)
            ? (string) $f['academic_year']
            : ($semester === Semester::Odd ? $ref->year.'/'.($ref->year + 1) : ($ref->year - 1).'/'.$ref->year);

        return [$year, $semester];
    }

    /** Kelompok yang masuk laporan: satu kelompok bila dipilih, selain itu kelompok dari Pertemuan sesuai penyaring. @return \Illuminate\Support\Collection<int, LearningGroup> */
    private static function groupsFor(array $f)
    {
        if (filled($f['group_id'] ?? null)) {
            return LearningGroup::query()->whereKey($f['group_id'])->get();
        }
        $q = Meeting::query()
            ->when(filled($f['school_id'] ?? null), fn ($q) => $q->where('school_id', $f['school_id']))
            ->when(filled($f['tutor_id'] ?? null), fn ($q) => $q->whereHas('tutors', fn ($t) => $t->where('tutor_id', $f['tutor_id'])));

        return LearningGroup::query()->whereIn('id', $q->select('learning_group_id'))->with('division.school:id,name')->orderBy('name')->get();
    }

    /**
     * Rekap Nilai Siswa dari data nilai terbaru (StudentGrades), sama dengan menu Nilai Tentor: teori dan praktik per bulan,
     * UTS, PAS, nilai akhir, dan baris Rata-rata, Nilai tertinggi, Nilai terendah.
     * Kolom terakhir tetap "Rata-rata" (= nilai akhir) agar kontrak API lama tidak berubah.
     */
    private static function scores(array $f): array
    {
        [$year, $semester] = self::term($f);
        $recaps = self::groupsFor($f)->mapWithKeys(fn (LearningGroup $g) => [$g->id => [$g, StudentGrades::recap($g->id, $year, $semester, filled($f['tutor_id'] ?? null) ? (int) $f['tutor_id'] : null)]]);
        $months = $recaps->flatMap(fn ($r) => collect($r[1]['months']))->unique('key')->sortBy('key')->values();
        $num = fn ($v) => $v === null ? '' : StudentGrades::fmt((float) $v);

        $raw = [];
        foreach ($recaps as [$g, $recap]) {
            foreach ($recap['rows'] as $r) {
                $raw[] = ['name' => $r['name'], 'group' => $g->label(), 'cells' => [
                    ...$months->map(fn ($m) => $r['theory'][$m['key']] ?? null)->all(),
                    ...$months->map(fn ($m) => $r['practical'][$m['key']] ?? null)->all(),
                    $r['uts'], $r['pas'], $r['prac'], $r['final'],
                ], 'letters' => [$r['prac_letter'], $r['final_letter']]];
            }
        }
        usort($raw, fn ($a, $b) => [$a['group'], $a['name']] <=> [$b['group'], $b['name']]);

        $m = $months->count();
        $headers = ['Nama siswa', 'Kelompok', ...$months->map(fn ($x) => 'Teori '.$x['label'])->all(), ...$months->map(fn ($x) => 'Praktik '.$x['label'])->all(), 'UTS', 'PAS', 'Praktik', 'Huruf praktik', 'Huruf akhir', 'Rata-rata'];
        $rows = array_map(function ($r) use ($num) {
            $c = $r['cells'];
            $final = array_pop($c);
            $prac = array_pop($c);

            return [$r['name'], $r['group'], ...array_map($num, $c), $num($prac), $r['letters'][0], $r['letters'][1], $num($final)];
        }, $raw);

        // Baris ringkasan memakai kolom angka yang sama dengan tabel: teori, praktik, UTS, PAS, praktik, lalu nilai akhir (huruf dilewati).
        $col = fn (int $i) => collect($raw)->pluck("cells.$i")->filter(fn ($v) => $v !== null);
        $stat = function (string $label, callable $fn) use ($col, $num, $m) {
            $cell = fn (int $i) => ($v = $col($i))->isEmpty() ? '' : $num($fn($v));

            return [$label, '', ...array_map($cell, range(0, $m * 2 + 2)), '', '', $cell($m * 2 + 3)];
        };

        return [
            'headers' => $headers, 'rows' => $rows, 'term' => [$year, $semester],
            'groups' => [['Ulangan harian (teori)', $m], ['Nilai praktik', $m], ['UTS', 1], ['PAS', 1], ['Praktik', 1], ['Huruf praktik', 1], ['Huruf akhir', 1], ['Nilai akhir', 1]],
            'summary' => $rows === [] ? [] : [
                $stat('Rata-rata', fn ($v) => round($v->avg(), 1)),
                $stat('Nilai tertinggi', fn ($v) => $v->max()),
                $stat('Nilai terendah', fn ($v) => $v->min()),
            ],
        ];
    }

    /** Rekap Portofolio Siswa: jumlah karya per siswa per bulan dalam semester (minimal satu karya per bulan). */
    private static function portfolioRecap(array $f): array
    {
        [$year, $semester] = self::term($f);
        $tutorId = filled($f['tutor_id'] ?? null) ? (int) $f['tutor_id'] : null;
        $groups = self::groupsFor($f);
        $counts = $groups->mapWithKeys(fn (LearningGroup $g) => [$g->id => StudentGrades::portfolioCounts($g->id, $tutorId)]);
        [$from, $to] = $semester->bounds($year);
        $keys = [];
        for ($d = $from->startOfMonth(); $d->lte($to); $d = $d->addMonth()) {
            $keys[$d->format('Y-m')] = $d->translatedFormat('F');
        }

        $rows = [];
        foreach ($groups as $g) {
            $names = Student::query()->whereIn('id', StudentGrades::students($g->id, $to)->pluck('id')->merge(array_keys($counts[$g->id])))->orderBy('name')->pluck('name', 'id');
            foreach ($names as $sid => $name) {
                $mine = $counts[$g->id][$sid] ?? [];
                $rows[] = [$name, $g->label(), ...collect($keys)->map(fn ($l, $k) => $mine[$k] ?? 'Belum ada')->values()->all(), array_sum($mine)];
            }
        }

        return ['headers' => ['Nama siswa', 'Kelompok', ...array_values($keys), 'Jumlah'], 'rows' => $rows, 'term' => [$year, $semester]];
    }

    /** Daftar karya Portofolio Siswa pada periode: siswa, kelompok, bulan, judul, jenis, tentor. */
    private static function portfolios(array $f): array
    {
        $groupIds = self::groupsFor($f)->pluck('id');
        $rows = StudentPortfolio::query()->with(['student:id,name', 'group:id,name', 'tutor:id,name'])
            ->whereIn('learning_group_id', $groupIds)
            ->when(filled($f['tutor_id'] ?? null), fn ($q) => $q->where('tutor_id', $f['tutor_id']))
            ->when(filled($f['from'] ?? null), fn ($q) => $q->whereDate('month', '>=', CarbonImmutable::parse($f['from'])->startOfMonth()->toDateString()))
            ->when(filled($f['to'] ?? null), fn ($q) => $q->whereDate('month', '<=', $f['to']))
            ->orderBy('month')->orderBy('learning_group_id')->orderBy('student_id')->get();

        return ['headers' => ['Nama siswa', 'Kelompok', 'Bulan', 'Karya', 'Jenis', 'Tentor'],
            'rows' => $rows->map(fn (StudentPortfolio $p) => [
                (string) $p->student?->name, (string) $p->group?->label(), $p->month->translatedFormat('F Y'), $p->title,
                $p->kindLabel(), (string) $p->tutor?->name,
            ])->all()];
    }

    /** Rekap Presensi Tentor: masuk, pulang, dan status presensi per Pertemuan. */
    private static function tutorPresence(array $f): array
    {
        $rows = Attendance::query()->with(['tutor:id,name', 'meeting.school:id,name', 'meeting.group:id,name'])
            ->whereIn('meeting_id', self::meetings($f)->pluck('meetings.id'))
            ->when(filled($f['tutor_id'] ?? null), fn ($q) => $q->where('tutor_id', $f['tutor_id']))
            ->when(filled($f['status'] ?? null), fn ($q) => $q->where('status', $f['status']))
            ->get()->sortBy(fn ($a) => $a->meeting->date->toDateString().$a->meeting->starts_at.$a->tutor?->name);

        return ['headers' => ['Tentor', 'Sekolah', 'Kelompok', 'Pertemuan', 'Masuk', 'Pulang', 'Status'],
            'rows' => $rows->map(fn (Attendance $a) => [
                (string) $a->tutor?->name, $a->meeting->school->name, $a->meeting->group->label(), $a->meeting->date->translatedFormat('d M Y').' '.$a->meeting->timeLabel(),
                $a->check_in_at?->timezone('Asia/Jakarta')->format('H.i') ?? '-', $a->check_out_at?->timezone('Asia/Jakarta')->format('H.i') ?? '-', $a->status->label(),
            ])->values()->all()];
    }

    /**
     * @param  array<string, mixed>  $snap
     */
    private static function resultLabel(array $snap, bool $hasReport): string
    {
        $raw = (string) ($snap['result'] ?? $snap['outcome'] ?? ($hasReport ? 'held' : ''));

        return self::RESULTS[$raw] ?? $raw;
    }

    /**
     * Jumlah siswa berstatus hadir; format lama {"hadir": n} tetap dibaca.
     *
     * @param  array<int|string, mixed>  $attendance
     */
    private static function presentCount(array $attendance): int
    {
        if (isset($attendance['hadir']) && is_numeric($attendance['hadir'])) {
            return (int) $attendance['hadir'];
        }

        return collect($attendance)->filter(fn ($v) => $v === 'present')->count();
    }

    private static function label(mixed $v): string
    {
        return is_object($v) && method_exists($v, 'label') ? $v->label() : (string) (is_object($v) ? $v->value : $v);
    }
}
