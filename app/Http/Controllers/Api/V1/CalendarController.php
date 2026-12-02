<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Calendar\ClockTime;
use App\Domain\Calendar\NationalHolidays;
use App\Domain\Calendar\NonEffectiveDates;
use App\Domain\Calendar\ScheduleAgreements;
use App\Domain\Calendar\SchoolCalendar;
use App\Domain\Calendar\SchoolHours;
use App\Enums\Semester;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CalendarRules;
use App\Http\Requests\Api\V1\ReplaceSchoolHoursRequest;
use App\Http\Requests\Api\V1\ReviseScheduleAgreementRequest;
use App\Http\Requests\Api\V1\StoreNationalHolidayRequest;
use App\Http\Requests\Api\V1\StoreNonEffectiveDateRequest;
use App\Http\Requests\Api\V1\StoreScheduleAgreementRequest;
use App\Http\Requests\Api\V1\UpdateNationalHolidayRequest;
use App\Http\Resources\V1\NonEffectiveDateResource;
use App\Http\Resources\V1\ScheduleAgreementResource;
use App\Models\NationalHoliday;
use App\Models\NonEffectiveDate;
use App\Models\ScheduleAgreement;
use App\Models\School;
use App\Models\SchoolHour;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * @group Kesepakatan & Kalender (Admin)
 *
 * Kesepakatan jadwal, jam sekolah, libur nasional, dan tanggal tidak efektif (AD-06 / ADM-07).
 */
class CalendarController extends Controller
{
    /**
     * Daftar kesepakatan jadwal sekolah
     *
     * Terbaru dulu; `is_current` = versi yang berlaku (belum diganti revisi).
     */
    public function agreements(Request $request, School $school): AnonymousResourceCollection
    {
        $request->validate(['academic_year' => ['nullable', 'regex:/^\d{4}\/\d{4}$/'], 'semester' => ['nullable', 'in:odd,even']]);

        $agreements = ScheduleAgreement::query()
            ->where('school_id', $school->id)
            ->when($request->query('academic_year'), fn ($q, $y) => $q->where('academic_year', $y))
            ->when($request->query('semester'), fn ($q, $s) => $q->where('semester', $s))
            ->with(['slots', 'classes', 'supersededBy:id,supersedes_id'])
            ->orderByDesc('agreed_on')
            ->orderByDesc('id')
            ->paginate(20);

        return ScheduleAgreementResource::collection($agreements);
    }

    public function showAgreement(School $school, ScheduleAgreement $agreement): ScheduleAgreementResource
    {
        abort_unless($agreement->school_id === $school->id, 404);

        return (new ScheduleAgreementResource($agreement->load(['slots', 'classes', 'supersededBy:id,supersedes_id'])))
            ->withWarnings(ScheduleAgreements::warningsFor($agreement));
    }

    /**
     * Catat kesepakatan jadwal
     *
     * Kelas wajib termasuk kelas yang ikut pada formulir sekolah (AC-AD-06.1). Jam di luar jam sekolah
     * tidak ditolak, tetapi dikembalikan sebagai `warnings`.
     */
    public function storeAgreement(StoreScheduleAgreementRequest $request, School $school): JsonResponse
    {
        ['agreement' => $agreement, 'warnings' => $warnings] = ScheduleAgreements::create($school, $request->validated());

        return (new ScheduleAgreementResource($agreement->load('supersededBy:id,supersedes_id')))
            ->withWarnings($warnings)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Revisi kesepakatan jadwal
     *
     * Membuat kesepakatan baru yang merujuk kesepakatan ini; yang lama tetap tersimpan (AC-AD-06.2).
     */
    public function reviseAgreement(ReviseScheduleAgreementRequest $request, School $school, ScheduleAgreement $agreement): JsonResponse
    {
        abort_unless($agreement->school_id === $school->id, 404);

        ['agreement' => $revised, 'warnings' => $warnings] = ScheduleAgreements::revise($agreement, $request->validated());

        return (new ScheduleAgreementResource($revised->load('supersededBy:id,supersedes_id')))
            ->withWarnings($warnings)
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Jam sekolah satu semester
     */
    public function schoolHours(Request $request, School $school): JsonResponse
    {
        $request->validate(CalendarRules::term(), CalendarRules::messages(), CalendarRules::attributes());

        $hours = SchoolCalendar::hours($school, $request->query('academic_year'), Semester::from($request->query('semester')));

        return response()->json(['data' => self::hoursPayload($hours)]);
    }

    /**
     * Ganti jam sekolah satu semester
     *
     * Set lengkap; `ranges` kosong menghapus semua jam semester itu. Rentang satu hari tidak boleh beririsan.
     */
    public function replaceSchoolHours(ReplaceSchoolHoursRequest $request, School $school): JsonResponse
    {
        $data = $request->validated();
        $semester = Semester::from($data['semester']);

        SchoolHours::replace($school, $data['academic_year'], $semester, $data['ranges']);

        return response()->json(['data' => self::hoursPayload(SchoolCalendar::hours($school, $data['academic_year'], $semester))]);
    }

    /**
     * Daftar libur nasional per tahun
     */
    public function holidays(Request $request): JsonResponse
    {
        $request->validate(['year' => ['required', 'integer', 'between:2000,2100']]);

        $holidays = NationalHoliday::query()
            ->whereYear('date', (int) $request->query('year'))
            ->orderBy('date')
            ->limit(100)
            ->get();

        return response()->json(['data' => $holidays->map(fn (NationalHoliday $h) => self::holidayPayload($h))->all()]);
    }

    public function storeHoliday(StoreNationalHolidayRequest $request): JsonResponse
    {
        return response()->json(['data' => self::holidayPayload(NationalHolidays::create($request->validated()))], 201);
    }

    public function updateHoliday(UpdateNationalHolidayRequest $request, NationalHoliday $holiday): JsonResponse
    {
        return response()->json(['data' => self::holidayPayload(NationalHolidays::update($holiday, $request->validated()))]);
    }

    public function destroyHoliday(NationalHoliday $holiday): Response
    {
        NationalHolidays::delete($holiday);

        return response()->noContent();
    }

    /**
     * Daftar tanggal tidak efektif sekolah dalam rentang tanggal
     */
    public function nonEffectiveDates(Request $request, School $school): AnonymousResourceCollection
    {
        $request->validate(['from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from']]);

        $calendar = SchoolCalendar::between($school, CarbonImmutable::parse($request->query('from')), CarbonImmutable::parse($request->query('to')));

        return NonEffectiveDateResource::collection($calendar['non_effective']);
    }

    public function storeNonEffectiveDate(StoreNonEffectiveDateRequest $request, School $school): JsonResponse
    {
        return (new NonEffectiveDateResource(NonEffectiveDates::create($school, $request->validated())))->response()->setStatusCode(201);
    }

    public function updateNonEffectiveDate(StoreNonEffectiveDateRequest $request, School $school, NonEffectiveDate $date): NonEffectiveDateResource
    {
        abort_unless($date->school_id === $school->id, 404);

        return new NonEffectiveDateResource(NonEffectiveDates::update($date, $request->validated()));
    }

    public function destroyNonEffectiveDate(School $school, NonEffectiveDate $date): Response
    {
        abort_unless($date->school_id === $school->id, 404);

        NonEffectiveDates::delete($date);

        return response()->noContent();
    }

    /**
     * Kalender sekolah dalam rentang tanggal
     *
     * Libur nasional dan tanggal tidak efektif sekaligus, dipakai tampilan kalender dan penyusunan jadwal.
     */
    public function calendar(Request $request, School $school): JsonResponse
    {
        $request->validate(['from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from']]);

        $calendar = SchoolCalendar::between($school, CarbonImmutable::parse($request->query('from')), CarbonImmutable::parse($request->query('to')));

        return response()->json(['data' => [
            'holidays' => $calendar['holidays']->map(fn (NationalHoliday $h) => self::holidayPayload($h))->all(),
            'non_effective_dates' => NonEffectiveDateResource::collection($calendar['non_effective'])->resolve(),
        ]]);
    }

    /**
     * @param  iterable<SchoolHour>  $hours
     * @return list<array<string, mixed>>
     */
    private static function hoursPayload(iterable $hours): array
    {
        $rows = [];

        foreach ($hours as $h) {
            $rows[] = [
                'weekday' => $h->weekday->value,
                'weekday_label' => $h->weekday->label(),
                'starts_at' => ClockTime::format($h->starts_at),
                'ends_at' => ClockTime::format($h->ends_at),
            ];
        }

        return $rows;
    }

    /**
     * @return array{id: int, date: string, name: string}
     */
    private static function holidayPayload(NationalHoliday $holiday): array
    {
        return ['id' => $holiday->id, 'date' => $holiday->date->toDateString(), 'name' => $holiday->name];
    }
}
