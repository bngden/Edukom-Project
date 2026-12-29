<?php

namespace App\Domain\Students;

use App\Domain\Audit\Audit;
use App\Domain\Files\FileRules;
use App\Domain\Tutor\CurrentTutor;
use App\Enums\Semester;
use App\Exceptions\ApiException;
use App\Models\GroupMembership;
use App\Models\LearningGroup;
use App\Models\Meeting;
use App\Models\MeetingReport;
use App\Models\Student;
use App\Models\StudentPortfolio;
use App\Models\StudentScore;
use App\Models\Tutor;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Satu-satunya tempat nilai mingguan, UTS/PAS, dan portofolio siswa disimpan dan dihitung.
 * Dipakai bersama oleh Laporan pertemuan, menu Siswa Tentor, dan pemantauan Admin, jadi tidak ada dua salinan data.
 */
class StudentGrades
{
    public const MIN = 0;

    public const MAX = 100;

    public const KINDS = ['weekly' => 'Mingguan', 'uts' => 'UTS', 'pas' => 'PAS'];

    /** Huruf: A di atas 86, B di atas 64, C di atas 50, D di atas 36, selain itu E. */
    public static function letter(?float $v): string
    {
        return match (true) {
            $v === null => '',
            $v > 86 => 'A',
            $v > 64 => 'B',
            $v > 50 => 'C',
            $v > 36 => 'D',
            default => 'E',
        };
    }

    /** 80.2 → "80,2"; 91.25 → "91,25"; null → "". */
    public static function fmt(?float $v): string
    {
        return $v === null ? '' : rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');
    }

    public static function weekStart(CarbonImmutable|string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date)->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
    }

    public static function weekLabel(CarbonImmutable $monday): string
    {
        $end = $monday->addDays(5);
        $same = $monday->month === $end->month;

        return $monday->translatedFormat('j').($same ? '' : ' '.$monday->translatedFormat('F')).' - '.$end->translatedFormat('j F Y');
    }

    // ---------------------------------------------------------------- lingkup tentor

    /**
     * Kombinasi sekolah, kelompok, dan modul yang ditugaskan kepada tentor (Penugasan Sah pada Pertemuan Terbit).
     *
     * @return Collection<int, object{school_id:int, learning_group_id:int, program_id:int}>
     */
    public static function assignments(Tutor $tutor, ?string $academicYear = null, ?Semester $semester = null): Collection
    {
        return CurrentTutor::meetings($tutor)
            ->when($academicYear && $semester, fn ($q) => $q->whereHas('schedule', fn ($s) => $s->where('academic_year', $academicYear)->where('semester', $semester->value)))
            ->get(['meetings.id', 'meetings.school_id', 'meetings.learning_group_id', 'meetings.program_id'])
            ->unique(fn ($m) => $m->school_id.'-'.$m->learning_group_id.'-'.$m->program_id)->values();
    }

    public static function assertTutorGroup(Tutor $tutor, int $groupId): LearningGroup
    {
        abort_unless(self::assignments($tutor)->contains('learning_group_id', $groupId), 404);

        return LearningGroup::query()->findOrFail($groupId);
    }

    /** @return Collection<int, Student> siswa aktif di kelompok pada pekan itu */
    public static function students(int $groupId, CarbonImmutable $weekStart): Collection
    {
        $q = GroupMembership::query()->where('learning_group_id', $groupId);
        GroupMembership::applyActiveOn($q, $weekStart->addDays(5));

        return Student::query()->whereIn('id', $q->pluck('student_id'))->orderBy('name')->get(['id', 'name']);
    }

    // ---------------------------------------------------------------- nilai

    /**
     * Pekan terkunci bila laporan tentor ini untuk kelompok itu pada pekan tersebut sudah terverifikasi.
     */
    public static function locked(Tutor $tutor, int $groupId, CarbonImmutable $weekStart): bool
    {
        $ids = Meeting::query()->where('learning_group_id', $groupId)
            ->whereBetween('date', [$weekStart->toDateString(), $weekStart->addDays(6)->toDateString()])->pluck('id');

        return MeetingReport::query()->where('tutor_id', $tutor->id)->whereIn('meeting_id', $ids)->where('status', 'verified')->exists();
    }

    /** @return Collection<int, StudentScore> keyed by student_id */
    public static function weekScores(Tutor $tutor, int $groupId, int $programId, string $kind, CarbonImmutable $weekStart): Collection
    {
        return StudentScore::query()->where(['tutor_id' => $tutor->id, 'learning_group_id' => $groupId, 'program_id' => $programId, 'kind' => $kind])
            ->whereDate('week_start', $weekStart->toDateString())->get()->keyBy('student_id');
    }

    /**
     * @param  list<array{student_id:int, theory?:int|string|null, practical?:int|string|null, note?:string|null}>  $rows
     * @param  array{theory_material?:?string, practical_material?:?string}  $materials
     * @return int jumlah baris tersimpan
     */
    public static function saveWeek(Tutor $tutor, int $groupId, int $programId, string $kind, CarbonImmutable $weekStart, array $rows, array $materials = []): int
    {
        self::assertTutorGroup($tutor, $groupId);
        if (! isset(self::KINDS[$kind])) {
            throw ApiException::validation('Jenis nilai tidak dikenal.', ['kind' => ['Pilih Mingguan, UTS, atau PAS.']]);
        }
        if (! self::assignments($tutor)->contains(fn ($a) => $a->learning_group_id === $groupId && $a->program_id === $programId)) {
            abort(404);
        }
        if (self::locked($tutor, $groupId, $weekStart)) {
            throw ApiException::conflict('Laporan sudah terverifikasi. Nilai hanya dapat diubah setelah Owner membuka kembali laporan.', [], 'REPORT_LOCKED');
        }

        $members = self::students($groupId, $weekStart)->pluck('id')->all();
        $errors = [];
        $clean = [];
        foreach ($rows as $i => $row) {
            $sid = (int) ($row['student_id'] ?? 0);
            if (! in_array($sid, $members, true)) {
                $errors["rows.$i.student_id"] = ['Siswa bukan anggota kelompok ini.'];

                continue;
            }
            $one = ['student_id' => $sid, 'note' => isset($row['note']) ? (trim((string) $row['note']) ?: null) : null];
            foreach (['theory', 'practical'] as $f) {
                $v = $row[$f] ?? null;
                $v = is_string($v) ? trim($v) : $v;
                if ($v === null || $v === '') {
                    $one[$f] = null;
                } elseif (! is_numeric($v) || (string) (int) $v !== (string) $v && ! is_int($v) || (int) $v < self::MIN || (int) $v > self::MAX) {
                    $errors["rows.$i.$f"] = ['Nilai harus bilangan bulat '.self::MIN.'–'.self::MAX.'.'];
                } else {
                    $one[$f] = (int) $v;
                }
            }
            $clean[] = $one;
        }
        if ($errors !== []) {
            throw ApiException::validation('Isian nilai tidak valid.', $errors);
        }

        $school = Meeting::query()->where('learning_group_id', $groupId)->value('school_id');

        return DB::transaction(function () use ($clean, $tutor, $groupId, $programId, $kind, $weekStart, $school, $materials) {
            foreach ($clean as $c) {
                $key = ['student_id' => $c['student_id'], 'program_id' => $programId, 'tutor_id' => $tutor->id, 'kind' => $kind, 'week_start' => $weekStart->toDateString()];
                $s = StudentScore::query()->firstOrNew($key);
                $before = $s->exists ? $s->only(['theory_score', 'practical_score', 'note']) : null;
                $s->fill([
                    'school_id' => $school, 'learning_group_id' => $groupId,
                    'theory_score' => $c['theory'], 'practical_score' => $c['practical'], 'note' => $c['note'],
                    'theory_material' => $kind === 'weekly' ? null : ($materials['theory_material'] ?? null),
                    'practical_material' => $kind === 'weekly' ? null : ($materials['practical_material'] ?? null),
                ]);
                if ($s->exists && ! $s->isDirty()) {
                    continue;
                }
                $s->save();
                Audit::record('student_score.saved', $s, $before, $s->only(['theory_score', 'practical_score', 'note']));
            }

            return count($clean);
        });
    }

    // ---------------------------------------------------------------- rekap

    /**
     * Rekap nilai satu kelompok dan semester.
     * Nilai bulanan = rata-rata nilai mingguan bulan itu; nilai akhir = rata-rata semua nilai terisi (bulanan teori, bulanan praktik, UTS, PAS).
     * Nilai kosong tidak dihitung nol.
     *
     * @return array{months: list<array{key:string,label:string}>, rows: list<array<string,mixed>>, lowest: array<string,mixed>}
     */
    public static function recap(int $groupId, string $academicYear, Semester $semester, ?int $tutorId = null): array
    {
        [$from, $to] = $semester->bounds($academicYear);
        $meetingDates = Meeting::query()->where('learning_group_id', $groupId)->whereBetween('date', [$from->toDateString(), $to->toDateString()])->pluck('date');
        $scores = StudentScore::query()->where('learning_group_id', $groupId)->whereBetween('week_start', [$from->startOfWeek()->toDateString(), $to->toDateString()])
            ->when($tutorId, fn ($q) => $q->where('tutor_id', $tutorId))->get();

        $monthKeys = $meetingDates->map(fn ($d) => CarbonImmutable::parse($d)->format('Y-m'))
            ->merge($scores->map(fn ($s) => $s->week_start->format('Y-m')))->unique()->sort()->values();
        $months = $monthKeys->map(fn ($k) => ['key' => $k, 'label' => CarbonImmutable::parse($k.'-01')->translatedFormat('M')])->all();

        $ids = $scores->pluck('student_id')->merge(self::students($groupId, $to)->pluck('id'))->unique();
        $names = Student::query()->whereIn('id', $ids)->orderBy('name')->pluck('name', 'id');
        $avg = fn (Collection $c) => $c->isEmpty() ? null : round($c->avg(), 2);

        $rows = [];
        foreach ($names as $sid => $name) {
            $mine = $scores->where('student_id', $sid);
            $weekly = $mine->where('kind', 'weekly');
            $theory = $practical = [];
            foreach ($monthKeys as $k) {
                $in = $weekly->filter(fn ($s) => $s->week_start->format('Y-m') === $k);
                $theory[$k] = $avg($in->pluck('theory_score')->filter(fn ($v) => $v !== null));
                $practical[$k] = $avg($in->pluck('practical_score')->filter(fn ($v) => $v !== null));
            }
            $exam = fn (string $kind) => $avg($mine->where('kind', $kind)->flatMap(fn ($s) => [$s->theory_score, $s->practical_score])->filter(fn ($v) => $v !== null));
            $uts = $exam('uts');
            $pas = $exam('pas');
            $all = collect([...array_values($theory), ...array_values($practical), $uts, $pas])->filter(fn ($v) => $v !== null);
            $final = $avg($all);
            $prac = $avg(collect($practical)->filter(fn ($v) => $v !== null));
            $rows[] = [
                'student_id' => $sid, 'name' => $name, 'theory' => $theory, 'practical' => $practical, 'uts' => $uts, 'pas' => $pas,
                'final' => $final, 'final_letter' => self::letter($final), 'prac' => $prac, 'prac_letter' => self::letter($prac),
            ];
        }

        $low = fn (Collection $c) => ($c = $c->filter(fn ($v) => $v !== null))->isEmpty() ? null : $c->min();
        $lowest = [
            'theory' => collect($monthKeys)->mapWithKeys(fn ($k) => [$k => $low(collect($rows)->pluck("theory.$k"))])->all(),
            'practical' => collect($monthKeys)->mapWithKeys(fn ($k) => [$k => $low(collect($rows)->pluck("practical.$k"))])->all(),
            'uts' => $low(collect($rows)->pluck('uts')), 'pas' => $low(collect($rows)->pluck('pas')),
            'final' => $low(collect($rows)->pluck('final')), 'prac' => $low(collect($rows)->pluck('prac')),
        ];

        return ['months' => $months, 'rows' => $rows, 'lowest' => $lowest];
    }

    /** Rekap absen dibaca dari Laporan pertemuan (snapshot kehadiran). Tidak ada isian absen di menu Siswa. */
    public static function attendance(int $groupId, string $academicYear, Semester $semester): array
    {
        [$from, $to] = $semester->bounds($academicYear);
        $meetings = Meeting::query()->where('learning_group_id', $groupId)->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->where('status', 'published')->orderBy('date')->get(['id', 'date']);
        $reports = MeetingReport::query()->whereIn('meeting_id', $meetings->pluck('id'))
            ->whereIn('id', MeetingReport::query()->selectRaw('MAX(id)')->groupBy('meeting_id'))->get()->keyBy('meeting_id');
        $meetings = $meetings->filter(fn ($m) => isset($reports[$m->id]))->values();
        $mark = ['present' => '✓', 'sick' => 'S', 'permit' => 'I', 'absent' => 'A'];
        $by = [];
        foreach ($meetings as $m) {
            foreach (($reports[$m->id]->snapshot['attendance'] ?? []) as $sid => $v) {
                if (isset($mark[$v])) {
                    $by[(int) $sid][$m->id] = $mark[$v];
                }
            }
        }
        $names = Student::query()->whereIn('id', array_keys($by))->orderBy('name')->pluck('name', 'id');
        $dates = $meetings->map(fn ($m) => ['id' => $m->id, 'date' => $m->date, 'month' => $m->date->format('Y-m')])->all();

        return ['meetings' => $dates, 'rows' => $names->map(fn ($n, $sid) => ['student_id' => $sid, 'name' => $n, 'cells' => collect($dates)->map(fn ($d) => $by[$sid][$d['id']] ?? '')->all()])->values()->all()];
    }

    // ---------------------------------------------------------------- portofolio

    /** Minimal satu karya per siswa per bulan; hitung per bulan. @return array<int, array<string,int>> student_id => ['Y-m' => n] */
    public static function portfolioCounts(int $groupId, ?int $tutorId = null): array
    {
        $out = [];
        foreach (StudentPortfolio::query()->where('learning_group_id', $groupId)->when($tutorId, fn ($q) => $q->where('tutor_id', $tutorId))->get(['student_id', 'month']) as $p) {
            $k = $p->month->format('Y-m');
            $out[$p->student_id][$k] = ($out[$p->student_id][$k] ?? 0) + 1;
        }

        return $out;
    }

    public static function uploadPortfolio(Tutor $tutor, int $groupId, int $studentId, string $month, string $title, ?string $material, string $kind, UploadedFile $file, ?string $note): StudentPortfolio
    {
        $group = self::assertTutorGroup($tutor, $groupId);
        $monthStart = CarbonImmutable::parse($month.'-01')->startOfDay();
        if (! self::students($groupId, $monthStart->endOfMonth()->startOfDay())->contains('id', $studentId)
            && ! self::students($groupId, $monthStart->startOfWeek())->contains('id', $studentId)) {
            throw ApiException::validation('Siswa bukan anggota kelompok ini.', ['student_id' => ['Pilih siswa dari kelompok ini.']]);
        }
        if (($msg = FileRules::reject($file)) !== null) {
            throw ApiException::validation($msg, ['file' => [$msg]]);
        }
        $assign = self::assignments($tutor)->firstWhere('learning_group_id', $groupId);

        return DB::transaction(function () use ($tutor, $group, $assign, $studentId, $monthStart, $title, $material, $kind, $file, $note) {
            $p = StudentPortfolio::query()->create([
                'school_id' => $assign->school_id, 'program_id' => $assign->program_id, 'learning_group_id' => $group->id, 'student_id' => $studentId, 'tutor_id' => $tutor->id,
                'month' => $monthStart->toDateString(), 'title' => mb_substr($title, 0, 200), 'material' => $material ? mb_substr($material, 0, 200) : null,
                'kind' => $kind === 'progress' ? 'progress' : 'final', 'file_path' => Storage::putFile('student-portfolios', $file),
                'file_name' => mb_substr($file->getClientOriginalName(), 0, 200), 'note' => $note ? mb_substr($note, 0, 1000) : null,
            ]);
            Audit::record('student_portfolio.uploaded', $p, null, ['title' => $p->title, 'file' => $p->file_name]);

            return $p;
        });
    }
}
