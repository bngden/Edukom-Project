<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Scheduling\ScheduleBoard;
use App\Domain\Scheduling\Schedules;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AssignScheduleRowRequest;
use App\Http\Requests\Api\V1\StoreScheduleRequest;
use App\Http\Resources\V1\ScheduleResource;
use App\Models\Schedule;
use App\Models\ScheduleAgreement;
use App\Models\ScheduleAgreementRow;
use App\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Jadwal (Admin)
 *
 * Penyusunan jadwal per kesepakatan Lengkap, sepuluh pemeriksaan, dan Selesaikan Penyusunan (AD-07).
 */
class ScheduleController extends Controller
{
    public function index(Request $request, School $school): AnonymousResourceCollection
    {
        $request->validate(['academic_year' => ['nullable', 'regex:/^\d{4}\/\d{4}$/'], 'semester' => ['nullable', 'in:odd,even']]);

        $schedules = Schedule::query()
            ->where('school_id', $school->id)
            ->when($request->query('academic_year'), fn ($q, $y) => $q->where('academic_year', $y))
            ->when($request->query('semester'), fn ($q, $s) => $q->where('semester', $s))
            ->latest('id')
            ->paginate(20);

        return ScheduleResource::collection($schedules);
    }

    /**
     * Buat jadwal dari kesepakatan
     *
     * Hanya kesepakatan Lengkap versi terbaru (409 `AGREEMENT_INCOMPLETE`, `AGREEMENT_SUPERSEDED`); satu kesepakatan
     * satu jadwal (409 `SCHEDULE_EXISTS`).
     */
    public function store(StoreScheduleRequest $request, School $school): JsonResponse
    {
        $agreement = ScheduleAgreement::query()->where('school_id', $school->id)->findOrFail($request->validated('schedule_agreement_id'));

        return (new ScheduleResource(Schedules::create($agreement)))->withBoard()->response()->setStatusCode(201);
    }

    /**
     * Detail jadwal
     *
     * Baris kesepakatan beserta tentor, Pertemuan dengan hasil sepuluh pemeriksaan (Lolos, Tidak Lolos, Belum
     * Diperiksa), ringkasan, dan kelompok yang belum memiliki Pertemuan.
     */
    public function show(School $school, Schedule $schedule): ScheduleResource
    {
        $this->assertOwned($school, $schedule);

        return (new ScheduleResource($schedule))->withBoard();
    }

    /**
     * Tentor aktif, ketersediaan, dan Pertemuan di sekolah lain
     */
    public function tutors(School $school, Schedule $schedule): JsonResponse
    {
        $this->assertOwned($school, $schedule);

        return response()->json(['data' => ScheduleBoard::tutors($schedule)]);
    }

    /**
     * Tunjuk tentor untuk satu baris kesepakatan
     *
     * Membentuk Pertemuan setiap pekan dari tanggal mulai sampai tanggal akhir pelaksanaan; libur nasional, tanggal
     * tidak efektif, dan tanggal yang sudah lewat dilewati (`skipped_dates`). 409 `SCHEDULE_NOT_DRAFT` bila sudah
     * Siap Terbit.
     */
    public function assignRow(AssignScheduleRowRequest $request, School $school, Schedule $schedule, ScheduleAgreementRow $row): ScheduleResource
    {
        $this->assertOwned($school, $schedule);
        Schedules::assignRow($schedule, $row, $request->validated());

        return (new ScheduleResource($schedule->refresh()))->withBoard();
    }

    public function clearRow(School $school, Schedule $schedule, ScheduleAgreementRow $row): ScheduleResource
    {
        $this->assertOwned($school, $schedule);
        Schedules::clearRow($schedule, $row);

        return (new ScheduleResource($schedule->refresh()))->withBoard();
    }

    /**
     * Selesaikan Penyusunan
     *
     * 409 `SCHEDULE_HAS_FAILED_MEETINGS` (errors.meetings = {meeting_id: [hal yang tidak terpenuhi]}) atau
     * `SCHEDULE_ROWS_UNASSIGNED`. Berhasil → jadwal dan seluruh Pertemuan Siap Terbit.
     */
    public function complete(School $school, Schedule $schedule): ScheduleResource
    {
        $this->assertOwned($school, $schedule);

        return (new ScheduleResource(Schedules::complete($schedule)))->withBoard();
    }

    private function assertOwned(School $school, Schedule $schedule): void
    {
        abort_unless($schedule->school_id === $school->id, 404);
    }
}
