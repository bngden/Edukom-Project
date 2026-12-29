<?php

namespace App\Http\Controllers\Web\Tentor;

use App\Domain\Students\StudentGrades;
use App\Domain\Tutor\CurrentTutor;
use App\Enums\Semester;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentPortfolio;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menu Siswa Portal Tentor (Batch 8): rekap absen (baca saja dari Laporan pertemuan), nilai, dan portofolio.
 * Tentor hanya melihat sekolah, kelompok, dan siswa pada penugasannya.
 */
class SiswaController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('tentor.siswa.absen');
    }

    public function absen(Request $request): View
    {
        $c = $this->context($request);
        $data = $c['group'] ? StudentGrades::attendance($c['group']['id'], $c['year'], $c['semester']) : ['meetings' => [], 'rows' => []];
        $months = collect($data['meetings'])->groupBy('month');
        $month = (string) $request->query('bulan');
        if (! $months->has($month)) {
            $month = (string) ($months->keys()->last() ?? '');
        }

        return view('tentor.siswa.absen', $c + ['att' => $data, 'months' => $months, 'month' => $month]);
    }

    public function nilai(Request $request): View
    {
        $c = $this->context($request);
        $weeks = $c['group'] ? $this->weeks($c) : [];
        $week = $request->query('minggu') ? StudentGrades::weekStart((string) $request->query('minggu')) : $this->defaultWeek($weeks);
        $kind = array_key_exists((string) $request->query('jenis'), StudentGrades::KINDS) ? (string) $request->query('jenis') : 'weekly';
        $students = collect();
        $scores = collect();
        $locked = false;
        if ($c['group'] && $week) {
            $students = StudentGrades::students($c['group']['id'], $week);
            $scores = StudentGrades::weekScores($c['tutor'], $c['group']['id'], $c['group']['program_id'], $kind, $week);
            $locked = StudentGrades::locked($c['tutor'], $c['group']['id'], $week);
        }
        $first = $scores->first();

        return view('tentor.siswa.nilai', $c + [
            'weeks' => $weeks, 'week' => $week, 'kind' => $kind, 'students' => $students, 'scores' => $scores, 'locked' => $locked,
            'materials' => ['theory' => $first?->theory_material, 'practical' => $first?->practical_material],
            'scored' => $students->filter(fn ($s) => $scores->has($s->id) && ($scores[$s->id]->theory_score !== null || $scores[$s->id]->practical_score !== null))->count(),
        ]);
    }

    public function simpanNilai(Request $request): RedirectResponse
    {
        $tutor = CurrentTutor::for($request->user());
        $data = $request->validate([
            'kelompok' => ['required', 'integer'], 'modul' => ['required', 'integer'], 'jenis' => ['required', 'in:weekly,uts,pas'], 'minggu' => ['required', 'date'],
            'rows' => ['array'], 'rows.*.student_id' => ['required', 'integer'], 'rows.*.theory' => ['nullable'], 'rows.*.practical' => ['nullable'], 'rows.*.note' => ['nullable', 'string', 'max:1000'],
            'theory_material' => ['nullable', 'string', 'max:200'], 'practical_material' => ['nullable', 'string', 'max:200'], 'kembali' => ['nullable', 'string'],
        ]);

        try {
            StudentGrades::saveWeek($tutor, (int) $data['kelompok'], (int) $data['modul'], $data['jenis'], StudentGrades::weekStart($data['minggu']), $data['rows'] ?? [],
                ['theory_material' => $data['theory_material'] ?? null, 'practical_material' => $data['practical_material'] ?? null]);
        } catch (ApiException $e) {
            return back()->withInput()->withErrors(collect($e->errors)->flatten()->all() ?: [$e->getMessage()]);
        }

        $back = $data['kembali'] ?? null;

        return ($back && str_starts_with($back, url('/tentor/')) ? redirect($back) : back())->with('status', 'Nilai tersimpan.');
    }

    public function rekapNilai(Request $request): View
    {
        $c = $this->context($request);
        $recap = $c['group'] ? StudentGrades::recap($c['group']['id'], $c['year'], $c['semester'], $c['tutor']->id) : ['months' => [], 'rows' => [], 'lowest' => []];
        $month = (string) $request->query('bulan');
        if (! collect($recap['months'])->contains('key', $month)) {
            $month = (string) (collect($recap['months'])->last()['key'] ?? '');
        }

        return view('tentor.siswa.rekap-nilai', $c + ['recap' => $recap, 'month' => $month]);
    }

    public function portofolio(Request $request): View
    {
        $c = $this->context($request);
        $students = collect();
        $counts = [];
        $months = [];
        if ($c['group']) {
            [$from, $to] = $c['semester']->bounds($c['year']);
            $students = StudentGrades::students($c['group']['id'], $to);
            $counts = StudentGrades::portfolioCounts($c['group']['id'], $c['tutor']->id);
            for ($m = $from->startOfMonth(); $m->lte($to); $m = $m->addMonth()) {
                $months[] = ['key' => $m->format('Y-m'), 'label' => $m->translatedFormat('F')];
            }
        }
        $current = now()->format('Y-m');
        $inMonth = $students->filter(fn ($s) => ($counts[$s->id][$current] ?? 0) > 0)->count();

        return view('tentor.siswa.portofolio', $c + ['students' => $students, 'counts' => $counts, 'months' => $months, 'current' => $current, 'inMonth' => $inMonth]);
    }

    public function portofolioSiswa(Request $request, int $student): View
    {
        $c = $this->context($request);
        abort_unless($c['group'], 404);
        $s = Student::query()->findOrFail($student);
        [, $to] = $c['semester']->bounds($c['year']);
        abort_unless(StudentGrades::students($c['group']['id'], $to)->contains('id', $s->id) || StudentPortfolio::query()->where('student_id', $s->id)->where('learning_group_id', $c['group']['id'])->exists(), 404);
        $items = StudentPortfolio::query()->where('student_id', $s->id)->where('learning_group_id', $c['group']['id'])->where('tutor_id', $c['tutor']->id)
            ->orderByDesc('month')->orderByDesc('created_at')->get()->groupBy(fn ($p) => $p->month->format('Y-m'));

        return view('tentor.siswa.portofolio-detail', $c + ['student' => $s, 'items' => $items]);
    }

    public function unggahPortofolio(Request $request): RedirectResponse
    {
        $tutor = CurrentTutor::for($request->user());
        $data = $request->validate([
            'kelompok' => ['required', 'integer'], 'student_id' => ['required', 'integer'], 'bulan' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'judul' => ['required', 'string', 'max:200'], 'materi' => ['nullable', 'string', 'max:200'], 'jenis' => ['required', 'in:final,progress'],
            'berkas' => ['required', 'file'], 'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            StudentGrades::uploadPortfolio($tutor, (int) $data['kelompok'], (int) $data['student_id'], $data['bulan'], $data['judul'], $data['materi'] ?? null, $data['jenis'], $request->file('berkas'), $data['catatan'] ?? null);
        } catch (ApiException $e) {
            return back()->withInput()->withErrors(collect($e->errors)->flatten()->all() ?: [$e->getMessage()]);
        }

        return back()->with('status', 'Portofolio diunggah.');
    }

    public function gantiPortofolio(Request $request, int $portfolio): RedirectResponse
    {
        $p = $this->ownPortfolio($request, $portfolio);
        $request->validate(['berkas' => ['required', 'file']]);
        if (($msg = \App\Domain\Files\FileRules::reject($request->file('berkas'))) !== null) {
            return back()->withErrors([$msg]);
        }
        $old = $p->file_path;
        $p->update(['file_path' => Storage::putFile('student-portfolios', $request->file('berkas')), 'file_name' => mb_substr($request->file('berkas')->getClientOriginalName(), 0, 200)]);
        Storage::delete($old);

        return back()->with('status', 'Berkas diganti.');
    }

    public function hapusPortofolio(Request $request, int $portfolio): RedirectResponse
    {
        $this->ownPortfolio($request, $portfolio)->delete();

        return back()->with('status', 'Portofolio dihapus.');
    }

    public function berkas(Request $request, int $portfolio): StreamedResponse
    {
        $p = $this->ownPortfolio($request, $portfolio);
        abort_unless(Storage::exists($p->file_path), 404);

        return Storage::response($p->file_path, $p->file_name);
    }

    private function ownPortfolio(Request $request, int $id): StudentPortfolio
    {
        $tutor = CurrentTutor::for($request->user());

        return StudentPortfolio::query()->where('tutor_id', $tutor->id)->findOrFail($id);
    }

    /** @return list<CarbonImmutable> */
    private function weeks(array $c): array
    {
        [$from, $to] = $c['semester']->bounds($c['year']);
        $weeks = [];
        for ($w = StudentGrades::weekStart($from); $w->lte($to); $w = $w->addWeek()) {
            $weeks[] = $w;
        }

        return $weeks;
    }

    private function defaultWeek(array $weeks): ?CarbonImmutable
    {
        if ($weeks === []) {
            return null;
        }
        $now = StudentGrades::weekStart(now());

        return collect($weeks)->filter(fn ($w) => $w->lte($now))->last() ?? $weeks[0];
    }

    /**
     * Sekolah, kelas, kelompok, dan semester yang boleh dipilih tentor ini, beserta pilihan aktif.
     *
     * @return array<string, mixed>
     */
    private function context(Request $request): array
    {
        $tutor = CurrentTutor::for($request->user());
        $items = CurrentTutor::meetings($tutor)->with(['school:id,name', 'group.division', 'program:id,name,code', 'schedule:id,academic_year,semester'])
            ->get()->map(fn ($m) => [
                'school_id' => $m->school_id, 'school' => $m->school->name, 'group_id' => $m->learning_group_id, 'group' => $m->group, 'grade' => $m->group->division?->grade,
                'program_id' => $m->program_id, 'program' => $m->program->name, 'year' => $m->schedule->academic_year, 'semester' => $m->schedule->semester->value ?? (string) $m->schedule->semester,
            ]);

        $terms = $items->map(fn ($i) => $i['year'].'|'.$i['semester'])->unique()->sort()->values();
        $term = (string) $request->query('semester');
        if (! $terms->contains($term)) {
            $term = (string) ($terms->last() ?? '');
        }
        [$year, $sem] = array_pad(explode('|', $term), 2, null);
        $inTerm = $items->filter(fn ($i) => $i['year'] === $year && $i['semester'] === $sem);

        $schools = $inTerm->unique('school_id')->sortBy('school')->values();
        $schoolId = (int) $request->query('sekolah');
        if (! $schools->contains('school_id', $schoolId)) {
            $schoolId = (int) ($schools->first()['school_id'] ?? 0);
        }
        $inSchool = $inTerm->where('school_id', $schoolId);

        $grades = $inSchool->pluck('grade')->unique()->sort()->values();
        $grade = $request->query('kelas');
        if (! $grades->contains((int) $grade)) {
            $grade = $grades->first();
        }
        $inGrade = $inSchool->filter(fn ($i) => (int) $i['grade'] === (int) $grade);

        $groups = $inGrade->unique('group_id')->sortBy(fn ($i) => $i['group']->name)->values();
        $groupId = (int) $request->query('kelompok');
        if (! $groups->contains('group_id', $groupId)) {
            $groupId = (int) ($groups->first()['group_id'] ?? 0);
        }
        $programs = $inGrade->where('group_id', $groupId)->unique('program_id')->values();
        $programId = (int) $request->query('modul');
        $pick = $programs->firstWhere('program_id', $programId) ?? $programs->first();

        return [
            'tutor' => $tutor, 'year' => (string) $year, 'semester' => Semester::tryFrom((string) $sem) ?? Semester::Odd, 'term' => $term,
            'terms' => $terms->map(fn ($t) => ['value' => $t, 'label' => str_replace('|', ' ', preg_replace_callback('/\|(odd|even)$/', fn ($m) => '|'.Semester::from($m[1])->label(), $t))])->all(),
            'schools' => $schools->all(), 'schoolId' => $schoolId, 'grades' => $grades->all(), 'grade' => $grade,
            'groups' => $groups->map(fn ($i) => ['id' => $i['group_id'], 'label' => $i['group']->label()])->all(), 'groupId' => $groupId,
            'programs' => $programs->all(),
            'group' => $pick ? ['id' => $groupId, 'program_id' => $pick['program_id'], 'program' => $pick['program'], 'label' => $groups->firstWhere('group_id', $groupId)['group']->label(), 'school' => $pick['school'], 'grade' => $pick['grade']] : null,
        ];
    }
}
