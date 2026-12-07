<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Enrollment\EnrollmentChanges;
use App\Domain\Enrollment\EnrollmentForms;
use App\Domain\Enrollment\SchoolClasses;
use App\Domain\Enrollment\StudentEnrollments;
use App\Domain\Enrollment\StudentImport;
use App\Domain\School\Schools;
use App\Enums\StudentMatchResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ImportStudentsRequest;
use App\Http\Requests\Api\V1\ReactivateStudentRequest;
use App\Http\Requests\Api\V1\StoreEnrollmentFormRequest;
use App\Http\Requests\Api\V1\StoreSchoolClassRequest;
use App\Http\Requests\Api\V1\StoreStudentRequest;
use App\Http\Requests\Api\V1\TransferStudentClassRequest;
use App\Http\Requests\Api\V1\UpdateSchoolClassRequest;
use App\Http\Requests\Api\V1\WithdrawStudentRequest;
use App\Http\Resources\V1\EnrollmentFormResource;
use App\Http\Resources\V1\SchoolClassResource;
use App\Http\Resources\V1\StudentEnrollmentResource;
use App\Models\EnrollmentForm;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use App\Models\StudentEnrollmentChange;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * @group Peserta dan Kelas
 *
 * Formulir peserta, kelas, dan pendaftaran siswa per sekolah dan tahun ajaran (AD-02).
 * Admin mengelola; Owner dapat melihat.
 */
class EnrollmentController extends Controller
{
    /**
     * Daftar kelas satu sekolah
     *
     * Saring `academic_year`. Urut tingkat lalu nama, beserta jumlah siswanya.
     */
    public function classes(Request $request, School $school): AnonymousResourceCollection
    {
        $classes = SchoolClass::query()
            ->where('school_id', $school->id)
            ->when($request->query('academic_year'), fn ($q, $y) => $q->where('academic_year', $y))
            ->withCount('enrollments')
            ->orderBy('grade')
            ->orderBy('name')
            ->get();

        return SchoolClassResource::collection($classes);
    }

    /**
     * Tambah kelas
     *
     * Nama kelas unik per sekolah dan tahun ajaran, tanpa membedakan huruf besar/kecil dan
     * spasi berlebih (AC-ADM-02.3). Bila sudah ada → 409 `CLASS_NAME_TAKEN`.
     */
    public function storeClass(StoreSchoolClassRequest $request, School $school): JsonResponse
    {
        $class = SchoolClasses::create($school, $request->validated());

        return (new SchoolClassResource($class))->response()->setStatusCode(201);
    }

    /**
     * Ubah nama atau tingkat kelas
     */
    public function updateClass(UpdateSchoolClassRequest $request, School $school, SchoolClass $class): SchoolClassResource
    {
        return new SchoolClassResource(SchoolClasses::update($class, $request->validated()));
    }

    /**
     * Hapus kelas
     *
     * Hanya bila belum ada siswa; selain itu 409 `REFERENCE_IN_USE`.
     */
    public function destroyClass(School $school, SchoolClass $class): Response
    {
        SchoolClasses::delete($class);

        return response()->noContent();
    }

    /**
     * Daftar formulir peserta satu sekolah
     *
     * Urut tanggal penerimaan terbaru, beserta kelas yang ikut.
     */
    public function forms(Request $request, School $school): AnonymousResourceCollection
    {
        $forms = EnrollmentForm::query()
            ->where('school_id', $school->id)
            ->when($request->query('academic_year'), fn ($q, $y) => $q->where('academic_year', $y))
            ->with(['classes', 'creator'])
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return EnrollmentFormResource::collection($forms);
    }

    /**
     * Catat formulir peserta
     *
     * Wajib memuat berkas atau referensi formulir (AC-ADM-02.1). Isi `supersedes_id` untuk
     * formulir perbaikan; formulir lama tetap tersimpan (AC-ADM-02.2).
     */
    public function storeForm(StoreEnrollmentFormRequest $request, School $school): JsonResponse
    {
        $form = EnrollmentForms::create(
            $school,
            $request->safe()->except('form_file'),
            $request->file('form_file'),
        );

        return (new EnrollmentFormResource($form->load('classes')))
            ->additional(['meta' => [
                // Kelas yang hilang dari formulir perbaikan: siswa aktifnya perlu dikonfirmasi
                // keluar oleh Admin, tidak dijalankan otomatis (AC-ADM-02.16).
                'removed_classes' => SchoolClassResource::collection(EnrollmentForms::removedClasses($form))->resolve(),
            ]])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Daftar siswa satu kelas
     *
     * Dengan `?on=YYYY-MM-DD` hanya siswa yang aktif pada tanggal itu (AC-AD-02.7): siswa yang
     * baru masuk semester 2 tidak muncul pada tanggal semester 1, dan sebaliknya.
     */
    public function students(Request $request, School $school, SchoolClass $class): AnonymousResourceCollection
    {
        $on = $request->date('on') ?? today();

        return StudentEnrollmentResource::collection(
            StudentEnrollments::activeOn($class, $on)->load('schoolClass'),
        );
    }

    /**
     * Daftarkan siswa
     *
     * Nama, kelas, dan tanggal mulai ikut wajib; NIS dan NISN opsional (AC-AD-02.2). Pencocokan identitas
     * (AC-AD-02.3, 02.4):
     * - NISN sudah terdaftar → 409 `STUDENT_NISN_EXISTS` berisi siswa lama; kirim ulang dengan
     *   `decision=use_existing` + `confirmation_source`. `create_new` ditolak 422.
     * - NIS dipakai siswa lain di sekolah ini → 422 `STUDENT_NIS_TAKEN`.
     * - Nama + kelas sama → 409 `STUDENT_POSSIBLE_DUPLICATE`; `decision` = `use_existing` atau `create_new`.
     * - Sudah di kelas lain tahun ajaran ini → 409 `STUDENT_CLASS_MISMATCH` (tidak dipindahkan otomatis).
     * Pendaftaran berulang pada kelas yang sama → 200 `already_enrolled`, tanpa data ganda.
     */
    public function storeStudent(StoreStudentRequest $request, School $school, SchoolClass $class): JsonResponse
    {
        $data = $request->validated();

        $match = StudentEnrollments::enroll(
            $school,
            $data['academic_year'],
            $class,
            $data,
            $data['decision'] ?? null,
        );

        if ($match->needsAttention()) {
            $rejected = $match->result === StudentMatchResult::Rejected;

            return response()->json([
                'message' => $match->message(),
                'code' => $match->holdReason->code(),
                'errors' => $rejected ? ['nis' => [$match->message()]] : [],
                'data' => [
                    'result' => $match->result->value,
                    'result_label' => $match->result->label(),
                    'hold_reason' => $match->holdReason->value,
                    'hold_reason_label' => $match->holdReason->label(),
                    'allows_new_student' => $match->allowsNewStudent(),
                    'student' => $match->student === null ? null : [
                        'id' => $match->student->id,
                        'name' => $match->student->name,
                        'nis' => $match->student->nis,
                        'nisn' => $match->student->nisn,
                    ],
                    'class' => $match->enrollment?->schoolClass?->name,
                ],
            ], $rejected ? 422 : 409);
        }

        return response()->json([
            'data' => [
                'result' => $match->result->value,
                'result_label' => $match->result->label(),
                'student_id' => $match->student?->id,
            ],
        ], $match->result === StudentMatchResult::AlreadyEnrolled ? 200 : 201);
    }

    /**
     * Unggah berkas siswa
     *
     * Berkas CSV sesuai templat (kolom `nama;kelas;tanggal_mulai;nis;nisn`, pemisah `;` atau `,`, maks. 500 baris).
     * Baris yang benar tersimpan; baris yang ditolak atau perlu keputusan Admin dikembalikan di `rejected`
     * beserta nomor baris dan alasannya (AC-AD-02.5). Baris Sudah Terdaftar dihitung di `already`.
     */
    public function importStudents(ImportStudentsRequest $request, School $school): JsonResponse
    {
        Schools::assertActive($school);

        return response()->json([
            'data' => StudentImport::run($school, $request->validated('academic_year'), $request->file('file')),
        ]);
    }

    /**
     * Unduh templat unggah siswa
     */
    public function importTemplate(): Response
    {
        return response(StudentImport::template(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="templat-siswa.csv"',
        ]);
    }

    /**
     * Pindahkan siswa ke kelas lain
     *
     * Kelas tujuan wajib pada sekolah dan tahun ajaran yang sama. Tanggal berlaku boleh mundur;
     * dua perubahan dengan tanggal berlaku sama ditolak (409 `ENROLLMENT_CHANGE_EXISTS`).
     * Catatan pembelajaran sebelum tanggal berlaku tidak diubah (AC-ADM-02.13, 02.14).
     */
    public function transferClass(TransferStudentClassRequest $request, StudentEnrollment $enrollment): JsonResponse
    {
        $toClass = SchoolClass::query()->findOrFail($request->validated('to_class_id'));

        $change = EnrollmentChanges::transferClass(
            $enrollment,
            $toClass,
            (string) $request->validated('effective_from'),
            (string) $request->validated('confirmation_source'),
        );

        return response()->json(['data' => self::changePayload($change)], 201);
    }

    /**
     * Catat siswa keluar
     *
     * Wajib tanggal berlaku, alasan, dan sumber konfirmasi sekolah (AC-ADM-02.13). Siswa tidak
     * dihapus: ia hanya tidak lagi muncul pada tanggal sejak berlakunya.
     */
    public function withdrawStudent(WithdrawStudentRequest $request, StudentEnrollment $enrollment): JsonResponse
    {
        $change = EnrollmentChanges::withdraw(
            $enrollment,
            (string) $request->validated('effective_from'),
            (string) $request->validated('reason'),
            (string) $request->validated('confirmation_source'),
        );

        return response()->json(['data' => self::changePayload($change)], 201);
    }

    /**
     * Aktifkan kembali siswa yang keluar
     *
     * Memakai keikutsertaan yang sama, tanpa membuat keikutsertaan baru; setiap periode aktif
     * disimpan sebagai riwayat (AC-ADM-02.17).
     */
    public function reactivateStudent(ReactivateStudentRequest $request, StudentEnrollment $enrollment): JsonResponse
    {
        $toClass = $request->validated('to_class_id') === null
            ? null
            : SchoolClass::query()->findOrFail($request->validated('to_class_id'));

        $change = EnrollmentChanges::reactivate(
            $enrollment,
            (string) $request->validated('effective_from'),
            (string) $request->validated('confirmation_source'),
            $toClass,
        );

        return response()->json(['data' => self::changePayload($change)], 201);
    }

    /**
     * Riwayat perubahan dan periode aktif satu keikutsertaan
     */
    public function enrollmentHistory(StudentEnrollment $enrollment): JsonResponse
    {
        $changes = $enrollment->changes()->with(['fromClass', 'toClass', 'author'])->get();

        return response()->json([
            'data' => [
                'periods' => EnrollmentChanges::periodsFor($enrollment),
                'changes' => $changes->map(fn (StudentEnrollmentChange $c) => self::changePayload($c))->all(),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function changePayload(StudentEnrollmentChange $change): array
    {
        return [
            'id' => $change->id,
            'type' => $change->type->value,
            'type_label' => $change->type->label(),
            'effective_from' => $change->effective_from->toDateString(),
            'from_class' => $change->relationLoaded('fromClass') ? $change->fromClass?->name : null,
            'to_class' => $change->relationLoaded('toClass') ? $change->toClass?->name : null,
            'reason' => $change->reason,
            'confirmation_source' => $change->confirmation_source,
            'created_by' => $change->relationLoaded('author') ? $change->author?->name : null,
        ];
    }
}
