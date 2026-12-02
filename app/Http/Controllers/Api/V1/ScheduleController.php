<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Scheduling\ScheduleDrafts;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreScheduleDraftRequest;
use App\Http\Resources\V1\ScheduleDraftResource;
use App\Models\ScheduleDraft;
use App\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * @group Jadwal (Admin)
 *
 * Draf jadwal, pembentukan Pertemuan, dan pemeriksaan publikasi (AD-07 / ADM-08). Penerbitan menyusul (TA2.3b).
 */
class ScheduleController extends Controller
{
    public function index(Request $request, School $school): AnonymousResourceCollection
    {
        $request->validate(['academic_year' => ['nullable', 'regex:/^\d{4}\/\d{4}$/'], 'semester' => ['nullable', 'in:odd,even']]);

        $drafts = ScheduleDraft::query()
            ->where('school_id', $school->id)
            ->when($request->query('academic_year'), fn ($q, $y) => $q->where('academic_year', $y))
            ->when($request->query('semester'), fn ($q, $s) => $q->where('semester', $s))
            ->latest('id')
            ->paginate(20);

        return ScheduleDraftResource::collection($drafts);
    }

    /**
     * Detail draf beserta hasil pemeriksaan per Pertemuan
     *
     * Pemeriksaan a–k (AC-ADM-08.5): Lolos, Ditolak beserta alasan, atau Belum Diperiksa bila datanya belum tersedia.
     * `summary.publishable` = tidak ada Pertemuan yang Ditolak.
     */
    public function show(School $school, ScheduleDraft $draft): ScheduleDraftResource
    {
        abort_unless($draft->school_id === $school->id, 404);

        return (new ScheduleDraftResource($draft->load('meetings')))->withChecks();
    }

    /**
     * Simpan draf jadwal
     *
     * Draf boleh disimpan walau pemeriksaan belum terpenuhi. Pola mingguan membentuk satu Pertemuan per tanggal dan
     * melewati libur serta tanggal tidak efektif (`skipped_dates`). `coordination_notes` = {tutor_id: dasar koordinasi}.
     */
    public function store(StoreScheduleDraftRequest $request, School $school): JsonResponse
    {
        $draft = ScheduleDrafts::create($school, $request->validated());

        return (new ScheduleDraftResource($draft->load('meetings')))->withChecks()->response()->setStatusCode(201);
    }

    public function update(StoreScheduleDraftRequest $request, School $school, ScheduleDraft $draft): ScheduleDraftResource
    {
        abort_unless($draft->school_id === $school->id, 404);

        return (new ScheduleDraftResource(ScheduleDrafts::update($draft, $request->validated())->load('meetings')))->withChecks();
    }

    public function destroy(School $school, ScheduleDraft $draft): Response
    {
        abort_unless($draft->school_id === $school->id, 404);

        ScheduleDrafts::delete($draft);

        return response()->noContent();
    }
}
