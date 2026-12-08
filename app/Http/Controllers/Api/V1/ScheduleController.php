<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Scheduling\MeetingChanges;
use App\Domain\Scheduling\ScheduleBoard;
use App\Domain\Scheduling\Schedules;
use App\Enums\MeetingCancelCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AssignScheduleRowRequest;
use App\Http\Requests\Api\V1\CancelMeetingRequest;
use App\Http\Requests\Api\V1\RescheduleMeetingRequest;
use App\Http\Requests\Api\V1\ReturnScheduleRequest;
use App\Http\Requests\Api\V1\StoreScheduleRequest;
use App\Http\Resources\V1\MeetingResource;
use App\Http\Resources\V1\ScheduleResource;
use App\Models\Meeting;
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
 * Penyusunan jadwal per kesepakatan Lengkap, sepuluh pemeriksaan, Selesaikan Penyusunan (AD-07), dan penerbitan
 * (AD-08).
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

    /**
     * Pratinjau penerbitan
     *
     * Pertemuan per kelompok dibanding target program, beban tentor per pekan, kebutuhan laptop per tanggal (laptop
     * Tersedia belum dicatat), dan rekap sepuluh pemeriksaan (AC-AD-08.1).
     */
    public function preview(School $school, Schedule $schedule): JsonResponse
    {
        $this->assertOwned($school, $schedule);

        return response()->json(['data' => ScheduleBoard::preview($schedule, ScheduleBoard::for($schedule))]);
    }

    /**
     * Konfirmasi pemeriksaan laptop Belum Diperiksa
     *
     * Wajib sebelum terbit bila ada pemeriksaan laptop Belum Diperiksa (AC-AD-08.2). 409 `SCHEDULE_NOT_READY`.
     */
    public function confirmLaptopCheck(School $school, Schedule $schedule): ScheduleResource
    {
        $this->assertOwned($school, $schedule);

        return new ScheduleResource(Schedules::confirmLaptopCheck($schedule));
    }

    /**
     * Kembalikan ke Draf
     *
     * Catatan wajib (422). Seluruh Pertemuan kembali Draf; konfirmasi laptop dihapus (AC-AD-08.3).
     */
    public function returnToDraft(ReturnScheduleRequest $request, School $school, Schedule $schedule): ScheduleResource
    {
        $this->assertOwned($school, $schedule);

        return (new ScheduleResource(Schedules::returnToDraft($schedule, $request->validated('note'))))->withBoard();
    }

    /**
     * Terbitkan
     *
     * Sepuluh pemeriksaan diulang. 409 `LAPTOP_CHECK_UNCONFIRMED`; 409 `PUBLISH_FAILED` (errors.meetings =
     * {meeting_id: [hal]}, seluruh Pertemuan sudah dikembalikan ke Draf). Berhasil: Terbit + Penugasan Sah +
     * pemberitahuan tentor.
     */
    public function publish(Request $request, School $school, Schedule $schedule): ScheduleResource
    {
        $this->assertOwned($school, $schedule);
        $request->validate(['confirm_laptop_check' => ['sometimes', 'boolean']]);

        return (new ScheduleResource(Schedules::publish($schedule, $request->boolean('confirm_laptop_check'))))->withBoard();
    }

    /**
     * Jadwalkan ulang Pertemuan
     *
     * Hanya Pertemuan Terbit yang belum dimulai, ke tanggal dan jam mulai baru di dalam masa kesepakatan. Sepuluh
     * pemeriksaan dijalankan pada tanggal dan jam baru; gagal → 409 `RESCHEDULE_FAILED` (errors.checks) dan tidak ada
     * yang berubah. Pertemuan tetap yang sama (hitungan target tidak berkurang); tanggal dan jam lama masuk riwayat
     * (`reschedules`). 409 `MEETING_NOT_PUBLISHED`, `MEETING_CANCELLED`, `MEETING_PAST`.
     */
    public function rescheduleMeeting(RescheduleMeetingRequest $request, School $school, Schedule $schedule, Meeting $meeting): MeetingResource
    {
        $this->assertOwned($school, $schedule);
        abort_unless($meeting->schedule_id === $schedule->id, 404);

        $changed = MeetingChanges::reschedule($meeting, $request->validated('date'), $request->validated('starts_at'), $request->validated('reason'));

        return new MeetingResource($changed->load(['tutors.tutor:id,name', 'reschedules']));
    }

    /**
     * Batalkan Pertemuan
     *
     * Kategori (`cancelled_by_school`, `holiday`, `cancelled_by_edukom`), uraian alasan, dan hasil koordinasi dengan
     * sekolah wajib (422). Pertemuan Dibatalkan tidak dihitung terhadap target dan tidak dapat diterbitkan kembali
     * (409 `MEETING_CANCELLED`). Tentor yang ditugaskan menerima pemberitahuan.
     */
    public function cancelMeeting(CancelMeetingRequest $request, School $school, Schedule $schedule, Meeting $meeting): MeetingResource
    {
        $this->assertOwned($school, $schedule);
        abort_unless($meeting->schedule_id === $schedule->id, 404);

        $changed = MeetingChanges::cancel(
            $meeting,
            MeetingCancelCategory::from($request->validated('category')),
            $request->validated('reason'),
            $request->validated('coordination_result'),
        );

        return new MeetingResource($changed->load(['tutors.tutor:id,name', 'reschedules']));
    }

    private function assertOwned(School $school, Schedule $schedule): void
    {
        abort_unless($schedule->school_id === $school->id, 404);
    }
}
