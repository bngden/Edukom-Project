<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Enrollment\EnrollmentChanges;
use App\Domain\Enrollment\EnrollmentForms;
use App\Domain\Enrollment\SchoolClasses;
use App\Domain\Enrollment\StudentEnrollments;
use App\Domain\Enrollment\StudentImport;
use App\Domain\School\Schools;
use App\Enums\EnrollmentStatus;
use App\Enums\StudentHoldReason;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\Admin\ImportStudentsFormRequest;
use App\Http\Requests\Web\Admin\ReactivateStudentFormRequest;
use App\Http\Requests\Web\Admin\StoreClassFormRequest;
use App\Http\Requests\Web\Admin\StoreEnrollmentFormFormRequest;
use App\Http\Requests\Web\Admin\StoreStudentFormRequest;
use App\Http\Requests\Web\Admin\TransferClassFormRequest;
use App\Http\Requests\Web\Admin\UpdateClassFormRequest;
use App\Http\Requests\Web\Admin\UpdateStudentFormRequest;
use App\Http\Requests\Web\Admin\WithdrawStudentFormRequest;
use App\Models\EnrollmentForm;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Halaman Peserta & Kelas (AD-02): tab Formulir, Kelas, dan Siswa untuk satu sekolah
 * dan tahun ajaran. Memakai Action domain yang sama dengan API.
 */
class PesertaKelasController extends Controller
{
    /** Tab yang tersedia, sesuai desain Stitch. */
    private const TABS = ['formulir' => 'Formulir', 'kelas' => 'Kelas', 'siswa' => 'Siswa'];

    public function index(Request $request): View
    {
        $schools = School::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $school = $this->resolveSchool($request, $schools);
        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? $request->query('tab') : 'siswa';

        $data = [
            'schools' => $schools,
            'school' => $school,
            'tabs' => self::TABS,
            'tab' => $tab,
            'years' => collect(),
            'year' => null,
            'classes' => collect(),
            'forms' => collect(),
            'students' => null,
            'classFilter' => $request->query('kelas'),
            'statusFilter' => $request->query('status'),
            'statuses' => EnrollmentStatus::cases(),
        ];

        if ($school === null) {
            return view('admin.peserta-kelas', $data);
        }

        // Tahun ajaran diambil dari data yang ada (kelas dan kerja sama), bukan daftar tetap.
        $years = $school->classes()->reorder()->distinct()->orderByDesc('academic_year')->pluck('academic_year')
            ->merge($school->cooperations()->reorder()->distinct()->pluck('academic_year'))
            ->unique()
            ->sortDesc()
            ->values();

        $year = $request->query('tahun');

        if (! $years->contains($year)) {
            $year = $years->first();
        }

        $data['years'] = $years;
        $data['year'] = $year;

        if ($year === null) {
            return view('admin.peserta-kelas', $data);
        }

        $data['classes'] = $school->classes()->where('academic_year', $year)->withCount('enrollments')->get();

        if ($tab === 'formulir') {
            $data['forms'] = EnrollmentForm::query()
                ->where('school_id', $school->id)
                ->where('academic_year', $year)
                // supersedes.classes dimuat sekaligus: kartu formulir perbaikan menampilkan kelas formulir lamanya.
                ->with(['classes', 'supersedes.classes'])
                ->orderByDesc('received_at')
                ->orderByDesc('id')
                ->get();
        }

        if ($tab === 'siswa') {
            $data['students'] = StudentEnrollment::query()
                ->where('school_id', $school->id)
                ->where('academic_year', $year)
                ->when($data['classFilter'], fn ($q, $id) => $q->where('school_class_id', $id))
                ->when($data['statusFilter'], fn ($q, $s) => $q->where('status', $s))
                ->with(['student', 'schoolClass'])
                ->orderBy('school_class_id')
                ->orderBy('id')
                ->paginate(20)
                ->withQueryString();
        }

        return view('admin.peserta-kelas', $data);
    }

    public function storeClass(StoreClassFormRequest $request, School $school): RedirectResponse
    {
        $class = SchoolClasses::create($school, $request->validated());

        return $this->backToTab($school, $class->academic_year, 'kelas')
            ->with('status', "Kelas \"{$class->name}\" ditambahkan.");
    }

    public function storeForm(StoreEnrollmentFormFormRequest $request, School $school): RedirectResponse
    {
        $form = EnrollmentForms::create($school, $request->safe()->except('form_file'), $request->file('form_file'));
        $removed = EnrollmentForms::removedClasses($form);

        $message = $form->isCorrection() ? 'Formulir perbaikan dicatat.' : 'Formulir dicatat.';

        if ($removed->isNotEmpty()) {
            // Usulan siswa keluar perlu konfirmasi Admin, tidak dijalankan otomatis (AC-ADM-02.16).
            $message .= ' Kelas yang dikeluarkan: '.$removed->pluck('name')->join(', ')
                .'. Siswa aktif di kelas itu perlu Anda catat keluar sendiri.';
        }

        return $this->backToTab($school, $form->academic_year, 'formulir')->with('status', $message);
    }

    public function storeStudent(StoreStudentFormRequest $request, School $school, SchoolClass $class): RedirectResponse
    {
        $data = $request->validated();
        $match = StudentEnrollments::enroll($school, $data['academic_year'], $class, $data, $data['decision'] ?? null);

        $redirect = $this->backToTab($school, $data['academic_year'], 'siswa');

        if ($match->needsAttention()) {
            // Ditolak atau perlu keputusan: dialog dibuka lagi dengan siswa lama untuk dibandingkan (AC-AD-02.3, 02.4).
            return $redirect->withInput()
                ->withErrors(['held' => $match->message()], 'student')
                ->with('studentMatch', [
                    'reason' => $match->holdReason->value,
                    'title' => $match->holdReason->label(),
                    'explanation' => $match->holdReason->explanation(),
                    // Kelas Tidak Sesuai diselesaikan lewat Pindah kelas, bukan keputusan di dialog ini.
                    'decidable' => $match->isHeld() && $match->holdReason !== StudentHoldReason::ClassMismatch,
                    'allows_new' => $match->allowsNewStudent(),
                    'student' => $match->student?->only(['name', 'nis', 'nisn']),
                    'class' => $match->enrollment?->schoolClass?->name,
                ]);
        }

        return $redirect->with('status', match ($match->result->value) {
            'already_enrolled' => 'Siswa sudah terdaftar di kelas ini.',
            default => 'Siswa didaftarkan.',
        });
    }

    /**
     * Unggah berkas CSV siswa (AC-AD-02.5). Hasilnya (jumlah tersimpan dan baris ditolak) ditampilkan di tab Siswa.
     */
    public function importStudents(ImportStudentsFormRequest $request, School $school): RedirectResponse
    {
        Schools::assertActive($school);
        $year = (string) $request->validated('academic_year');
        $result = StudentImport::run($school, $year, $request->file('file'));

        return $this->backToTab($school, $year, 'siswa')->with('importResult', [
            ...$result,
            'file' => $request->file('file')->getClientOriginalName(),
        ]);
    }

    public function importTemplate(): Response
    {
        return response(StudentImport::template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="templat-siswa.csv"',
        ]);
    }

    public function transferClass(TransferClassFormRequest $request, StudentEnrollment $enrollment): RedirectResponse
    {
        $toClass = SchoolClass::query()->findOrFail($request->validated('to_class_id'));

        EnrollmentChanges::transferClass(
            $enrollment,
            $toClass,
            (string) $request->validated('effective_from'),
            (string) $request->validated('confirmation_source'),
        );

        return back()->with('status', "Siswa dipindahkan ke kelas {$toClass->name}.");
    }

    public function updateStudent(UpdateStudentFormRequest $request, StudentEnrollment $enrollment): RedirectResponse
    {
        StudentEnrollments::updateIdentity($enrollment, $request->validated());

        return back()->with('status', 'Data siswa disimpan.');
    }

    public function withdrawStudent(WithdrawStudentFormRequest $request, StudentEnrollment $enrollment): RedirectResponse
    {
        EnrollmentChanges::withdraw(
            $enrollment,
            (string) $request->validated('effective_from'),
            (string) $request->validated('reason'),
            (string) $request->validated('confirmation_source'),
        );

        return back()->with('status', 'Siswa dicatat keluar.');
    }

    public function reactivateStudent(ReactivateStudentFormRequest $request, StudentEnrollment $enrollment): RedirectResponse
    {
        EnrollmentChanges::reactivate(
            $enrollment,
            (string) $request->validated('effective_from'),
            (string) $request->validated('confirmation_source'),
        );

        return back()->with('status', 'Siswa diaktifkan kembali.');
    }

    public function updateClass(UpdateClassFormRequest $request, School $school, SchoolClass $class): RedirectResponse
    {
        SchoolClasses::update($class, $request->validated());

        return back()->with('status', 'Kelas disimpan.');
    }

    public function destroyClass(School $school, SchoolClass $class): RedirectResponse
    {
        SchoolClasses::delete($class);

        return back()->with('status', 'Kelas dihapus.');
    }

    private function resolveSchool(Request $request, mixed $schools): ?School
    {
        $id = $request->integer('sekolah');

        if ($id > 0) {
            return School::query()->find($id);
        }

        return $schools->first() === null ? null : School::query()->find($schools->first()->id);
    }

    private function backToTab(School $school, string $year, string $tab): RedirectResponse
    {
        return to_route('admin.peserta-kelas', ['sekolah' => $school->id, 'tahun' => $year, 'tab' => $tab]);
    }
}
