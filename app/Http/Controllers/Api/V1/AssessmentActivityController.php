<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Administration\AssessmentActivities;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListAssessmentActivitiesRequest;
use App\Http\Requests\Api\V1\StoreAssessmentActivityRequest;
use App\Models\AssessmentActivity;
use Illuminate\Http\JsonResponse;

/**
 * @group Kegiatan Penilaian (Admin)
 *
 * Kegiatan penilaian per sekolah dan program (AD-13). Hanya Admin; peran lain 403.
 */
class AssessmentActivityController extends Controller
{
    /**
     * Daftar kegiatan penilaian
     */
    public function index(ListAssessmentActivitiesRequest $request): JsonResponse
    {
        $page = AssessmentActivities::query($request->validated())->paginate(25);

        return response()->json([
            'data' => collect($page->items())->map(fn (AssessmentActivity $a) => self::resource($a))->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /**
     * Buat kegiatan penilaian
     *
     * Program harus ada pada kesepakatan jadwal Lengkap sekolah itu; tentukan `meeting_ids` dan/atau rentang tanggal.
     */
    public function store(StoreAssessmentActivityRequest $request): JsonResponse
    {
        return response()->json(['data' => self::resource(AssessmentActivities::create($request->validated()))], 201);
    }

    /**
     * Ubah kegiatan penilaian
     */
    public function update(StoreAssessmentActivityRequest $request, AssessmentActivity $assessmentActivity): JsonResponse
    {
        return response()->json(['data' => self::resource(AssessmentActivities::update($assessmentActivity, $request->validated()))]);
    }

    /**
     * Nonaktifkan kegiatan
     */
    public function deactivate(AssessmentActivity $assessmentActivity): JsonResponse
    {
        return response()->json(['data' => self::resource(AssessmentActivities::setActive($assessmentActivity, false))]);
    }

    /**
     * Aktifkan kembali kegiatan
     */
    public function activate(AssessmentActivity $assessmentActivity): JsonResponse
    {
        return response()->json(['data' => self::resource(AssessmentActivities::setActive($assessmentActivity, true))]);
    }

    /**
     * Hapus kegiatan (selalu ditolak 409)
     */
    public function destroy(AssessmentActivity $assessmentActivity): never
    {
        AssessmentActivities::delete($assessmentActivity);
    }

    /**
     * Pertemuan dan siswa sasaran kegiatan
     */
    public function targets(AssessmentActivity $assessmentActivity): JsonResponse
    {
        $meetings = AssessmentActivities::meetingsOf($assessmentActivity)->map(fn ($m) => [
            'id' => $m->id, 'date' => $m->date->toDateString(),
            'students' => AssessmentActivities::targetStudents($m)->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
        ]);

        return response()->json(['data' => $meetings]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function resource(AssessmentActivity $a): array
    {
        return ['id' => $a->id, 'name' => $a->name, 'school' => ['id' => $a->school_id, 'name' => $a->school?->name], 'program' => ['id' => $a->program_id, 'name' => $a->program?->name],
            'kind' => $a->kind->value, 'kind_label' => $a->kind->label(), 'is_required' => $a->is_required, 'is_active' => $a->is_active,
            'date_from' => $a->date_from?->toDateString(), 'date_to' => $a->date_to?->toDateString(), 'meetings_count' => $a->meetings_count ?? $a->meetings()->count(),
            'entries_count' => $a->entries_count ?? $a->entries()->count()];
    }
}
