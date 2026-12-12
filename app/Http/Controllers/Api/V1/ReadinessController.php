<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Readiness\NonDeviceIssues;
use App\Domain\Readiness\Readiness;
use App\Domain\Readiness\ReadinessCorrections;
use App\Domain\Readiness\ReadinessMonitor;
use App\Domain\Readiness\ReadinessPresenter;
use App\Enums\NonDeviceIssueStatus;
use App\Enums\ReadinessStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CorrectReadinessRequest;
use App\Http\Requests\Api\V1\ListReadinessRequest;
use App\Http\Requests\Api\V1\StoreNonDeviceIssueRequest;
use App\Http\Requests\Api\V1\UpdateNonDeviceIssueRequest;
use App\Http\Resources\V1\NonDeviceIssueResource;
use App\Models\Meeting;
use App\Models\NonDeviceIssue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Kesiapan Operasional (Admin)
 *
 * Status kesiapan perangkat per Pertemuan Terbit, koreksi Admin, dan kendala nonperangkat (AD-10).
 */
class ReadinessController extends Controller
{
    /**
     * Kesiapan Pertemuan
     *
     * Pertemuan Terbit yang belum lewat, dengan status otomatis, koreksi Admin (berdampingan), dan status efektif.
     * Sekolah yang memakai komputer sendiri → `school_device`. `window_days` null = jendela peringatan Belum
     * Dikonfigurasi Owner. Filter `school_id`, `status` (status efektif), `date_from`, `date_to`; maksimal 500 baris.
     */
    public function index(ListReadinessRequest $request): JsonResponse
    {
        $rows = ReadinessMonitor::rows($request->validated());

        return response()->json(['data' => [
            'window_days' => ReadinessMonitor::windowDays(),
            'rows' => array_map(ReadinessPresenter::row(...), $rows),
        ]]);
    }

    /**
     * Koreksi status kesiapan
     *
     * `status` (not_ready, partial, ready) dan `reason` wajib. Status otomatis tidak ditimpa. Pertemuan bukan Terbit →
     * 409 `MEETING_NOT_PUBLISHED`; sekolah komputer sendiri → 409 `SCHOOL_DEVICES`.
     */
    public function correct(CorrectReadinessRequest $request, Meeting $meeting): JsonResponse
    {
        ReadinessCorrections::record($meeting, ReadinessStatus::from($request->validated('status')), $request->validated('reason'));
        $meeting->load(['school:id,name', 'group:id,name', 'program:id,name', 'schedule:id,academic_year,semester']);

        return response()->json(['data' => ReadinessPresenter::row(Readiness::forMeetings(collect([$meeting]))[$meeting->id])], 201);
    }

    /**
     * Daftar kendala nonperangkat
     *
     * Bawaan: yang belum Selesai. Filter `status` (open, in_progress, resolved, all) dan `school_id`. 25 per halaman.
     */
    public function issues(Request $request): AnonymousResourceCollection
    {
        $request->validate(['status' => ['nullable', 'in:open,in_progress,resolved,all'], 'school_id' => ['nullable', 'integer']]);

        return NonDeviceIssueResource::collection(
            NonDeviceIssues::query($request->only(['status', 'school_id']))->with(['school:id,name', 'meetings.group:id,name', 'meetings.schedule:id,academic_year,semester'])->paginate(25),
        );
    }

    /**
     * Catat kendala nonperangkat
     *
     * Kategori `school_closed`, `power_network`, `other`; Pertemuan terdampak harus milik sekolah yang sama (422).
     * Status awal Terbuka. Jadwal tidak berubah; sesuaikan lewat penjadwalan ulang atau pembatalan (AD-09).
     */
    public function storeIssue(StoreNonDeviceIssueRequest $request): JsonResponse
    {
        return (new NonDeviceIssueResource(NonDeviceIssues::create($request->validated())))->response()->setStatusCode(201);
    }

    /**
     * Detail kendala beserta perkembangannya
     */
    public function showIssue(NonDeviceIssue $issue): NonDeviceIssueResource
    {
        return new NonDeviceIssueResource($issue->load(['school:id,name', 'meetings.group:id,name', 'meetings.schedule:id,academic_year,semester', 'updates.author:id,name']));
    }

    /**
     * Catat perkembangan kendala
     *
     * `status` in_progress atau resolved. Resolved wajib `final_action` (422). Kendala yang sudah Selesai →
     * 409 `ISSUE_RESOLVED`.
     */
    public function updateIssue(UpdateNonDeviceIssueRequest $request, NonDeviceIssue $issue): NonDeviceIssueResource
    {
        $v = $request->validated();

        return new NonDeviceIssueResource(NonDeviceIssues::update(
            $issue, NonDeviceIssueStatus::from($v['status']), $v['note'] ?? null, $v['action'] ?? null, $v['final_action'] ?? null,
        ));
    }
}
