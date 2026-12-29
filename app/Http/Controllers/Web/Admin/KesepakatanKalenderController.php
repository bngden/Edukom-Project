<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\ApiIndonesia\ApiIndonesiaUnavailable;
use App\Domain\Calendar\HolidaySync;
use App\Domain\Calendar\NationalHolidays;
use App\Domain\Calendar\NonEffectiveDates;
use App\Domain\Calendar\ScheduleAgreements;
use App\Domain\Calendar\SchoolCalendar;
use App\Domain\Calendar\SchoolHours;
use App\Enums\GroupDivisionStatus;
use App\Enums\NonEffectiveScope;
use App\Enums\Semester;
use App\Enums\Weekday;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\Admin\ReplaceHoursFormRequest;
use App\Http\Requests\Web\Admin\ReviseAgreementFormRequest;
use App\Http\Requests\Web\Admin\StoreAgreementFormRequest;
use App\Http\Requests\Web\Admin\StoreHolidayFormRequest;
use App\Http\Requests\Web\Admin\StoreNonEffectiveFormRequest;
use App\Http\Requests\Web\Admin\UpdateAgreementFormRequest;
use App\Models\LearningGroup;
use App\Models\NationalHoliday;
use App\Models\NonEffectiveDate;
use App\Models\Program;
use App\Models\ScheduleAgreement;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolCooperation;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Halaman Kesepakatan & Kalender (AD-06): kesepakatan jadwal, jam sekolah, libur nasional, dan tanggal
 * tidak efektif. Aturan bisnis di App\Domain\Calendar.
 */
class KesepakatanKalenderController extends Controller
{
    /** Tab sesuai desain Stitch. */
    private const TABS = ['kesepakatan' => 'Kesepakatan', 'jam' => 'Jam Sekolah', 'libur' => 'Libur Nasional', 'tidak-efektif' => 'Tanggal Tidak Efektif'];

    public function index(Request $request): View
    {
        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? $request->query('tab') : 'kesepakatan';
        $schools = School::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $school = $schools->firstWhere('id', $request->integer('sekolah')) ?? $schools->first();
        [$year, $semester] = $this->term($request);
        $month = $this->month($request);

        $data = [
            'tabs' => self::TABS,
            'tab' => $tab,
            'schools' => $schools,
            'school' => $school,
            'year' => $year,
            'semester' => $semester,
            'semesters' => Semester::cases(),
            // Jam sekolah dan kesepakatan hanya Senin–Sabtu (AC-AD-06.3).
            'weekdays' => array_values(array_filter(Weekday::cases(), fn (Weekday $d) => $d !== Weekday::Sunday)),
            'scopes' => NonEffectiveScope::cases(),
            'month' => $month,
            'holidayYear' => (int) ($request->query('tahun_libur') ?: today()->year),
            'sessionMinutes' => SchoolCalendar::sessionMinutes(),
            'query' => ['sekolah' => $school?->id, 'tahun' => $year, 'semester' => $semester->value],
        ];

        if ($tab === 'libur') {
            $data['holidays'] = NationalHoliday::query()->whereYear('date', $data['holidayYear'])->orderBy('date')->limit(100)->get();

            return view('admin.kesepakatan-kalender', $data);
        }

        if ($school === null) {
            return view('admin.kesepakatan-kalender', $data);
        }

        $data['classes'] = SchoolClass::query()->where('school_id', $school->id)->where('academic_year', $year)
            ->orderBy('grade')->orderBy('name')->get(['id', 'name', 'grade']);

        match ($tab) {
            'kesepakatan' => $data += $this->agreementData($school, $year, $semester),
            'jam' => $data['hours'] = SchoolCalendar::hours($school, $year, $semester),
            'tidak-efektif' => $data['calendar'] = SchoolCalendar::between($school, $month->startOfMonth(), $month->endOfMonth()),
            default => null,
        };

        return view('admin.kesepakatan-kalender', $data);
    }

    public function storeAgreement(StoreAgreementFormRequest $request, School $school): RedirectResponse
    {
        $agreement = ScheduleAgreements::create($school, $request->safe()->except('blanko'), $request->file('blanko'));

        return $this->back($school, 'kesepakatan', $agreement->academic_year, $agreement->semester)
            ->with('status', 'Kesepakatan jadwal dicatat ('.$agreement->status()->label().').');
    }

    public function updateAgreement(UpdateAgreementFormRequest $request, School $school, ScheduleAgreement $agreement): RedirectResponse
    {
        abort_unless($agreement->school_id === $school->id, 404);

        $updated = ScheduleAgreements::update($agreement, $request->safe()->except('blanko'), $request->file('blanko'));

        return $this->back($school, 'kesepakatan', $updated->academic_year, $updated->semester)
            ->with('status', 'Kesepakatan disimpan ('.$updated->status()->label().').');
    }

    public function reviseAgreement(ReviseAgreementFormRequest $request, School $school, ScheduleAgreement $agreement): RedirectResponse
    {
        abort_unless($agreement->school_id === $school->id, 404);

        $revised = ScheduleAgreements::revise($agreement, $request->safe()->except('blanko'), $request->file('blanko'));

        return $this->back($school, 'kesepakatan', $revised->academic_year, $revised->semester)
            ->with('status', 'Versi baru kesepakatan dicatat; versi lama tetap tersimpan.');
    }

    public function downloadBlanko(School $school, ScheduleAgreement $agreement): StreamedResponse
    {
        abort_unless($agreement->school_id === $school->id && $agreement->blanko_path !== null && Storage::exists($agreement->blanko_path), 404);

        return Storage::download($agreement->blanko_path, $agreement->blanko_name);
    }

    public function replaceHours(ReplaceHoursFormRequest $request, School $school): RedirectResponse
    {
        $data = $request->validated();
        $semester = Semester::from($data['semester']);

        SchoolHours::replace($school, $data['academic_year'], $semester, $data['ranges']);

        return $this->back($school, 'jam', $data['academic_year'], $semester)->with('status', 'Jam sekolah disimpan.');
    }

    public function storeHoliday(StoreHolidayFormRequest $request): RedirectResponse
    {
        $holiday = NationalHolidays::create($request->validated());

        return to_route('admin.kesepakatan-kalender', ['tab' => 'libur', 'tahun_libur' => $holiday->date->year])
            ->with('status', "Libur \"{$holiday->name}\" ditambahkan.");
    }

    /** Salin libur tahun terpilih dari API Indonesia. Libur manual dipertahankan; gagal tidak mengubah data. */
    public function syncHolidays(Request $request, HolidaySync $sync): RedirectResponse
    {
        $year = (int) $request->validate(['tahun_libur' => ['required', 'integer', 'between:2000,2100']])['tahun_libur'];
        $back = to_route('admin.kesepakatan-kalender', ['tab' => 'libur', 'tahun_libur' => $year]);

        try {
            $r = $sync->run($year);
        } catch (ApiIndonesiaUnavailable $e) {
            return $back->with('error', $e->getMessage().' Libur yang sudah ada tidak berubah.');
        }

        if ($r['fetched'] === 0) {
            return $back->with('status', "API Indonesia belum menyediakan data libur {$year}. Tambahkan secara manual bila perlu.");
        }

        return $back->with('status', "Sinkron selesai: {$r['created']} libur baru, {$r['updated']} diperbarui, {$r['skipped_manual']} libur manual dipertahankan.");
    }

    public function destroyHoliday(NationalHoliday $holiday): RedirectResponse
    {
        $year = $holiday->date->year;
        NationalHolidays::delete($holiday);

        return to_route('admin.kesepakatan-kalender', ['tab' => 'libur', 'tahun_libur' => $year])->with('status', 'Libur dihapus.');
    }

    public function storeNonEffective(StoreNonEffectiveFormRequest $request, School $school): RedirectResponse
    {
        $date = NonEffectiveDates::create($school, $request->validated());

        return to_route('admin.kesepakatan-kalender', [
            ...$this->termQuery($request), 'sekolah' => $school->id, 'tab' => 'tidak-efektif', 'bulan' => $date->starts_on->format('Y-m'),
        ])->with('status', 'Tanggal tidak efektif dicatat.');
    }

    public function destroyNonEffective(Request $request, School $school, NonEffectiveDate $date): RedirectResponse
    {
        abort_unless($date->school_id === $school->id, 404);

        $month = $date->starts_on->format('Y-m');
        NonEffectiveDates::delete($date);

        return to_route('admin.kesepakatan-kalender', [
            ...$this->termQuery($request), 'sekolah' => $school->id, 'tab' => 'tidak-efektif', 'bulan' => $month,
        ])->with('status', 'Tanggal tidak efektif dihapus.');
    }

    /**
     * Data tab Kesepakatan: kesepakatan semester ini, program aktif dari katalog, kelompok Final tahun ajaran ini,
     * dan tanggal akhir kerja sama untuk isian otomatis tanggal akhir pelaksanaan.
     *
     * @return array<string, mixed>
     */
    private function agreementData(School $school, string $year, Semester $semester): array
    {
        return [
            'agreements' => ScheduleAgreement::query()
                ->where('school_id', $school->id)->where('academic_year', $year)->where('semester', $semester)
                ->with(['rows.program:id,code,name,min_grade,max_grade', 'rows.group:id,name', 'supersededBy:id,supersedes_id', 'schedule:id,schedule_agreement_id,status'])
                ->orderByDesc('id')->limit(50)->get(),
            'programs' => Program::query()->where('is_active', true)->orderBy('code')->limit(200)
                ->get(['id', 'code', 'name', 'min_grade', 'max_grade']),
            'groups' => LearningGroup::query()
                ->whereHas('division', fn ($q) => $q->where('school_id', $school->id)->where('academic_year', $year)->where('status', GroupDivisionStatus::Final))
                ->with('division:id,grade')
                ->orderBy('group_division_id')->orderBy('sort_order')->orderBy('name')
                ->limit(200)
                ->get(['id', 'group_division_id', 'name']),
            'cooperationEnd' => SchoolCooperation::query()
                ->where('school_id', $school->id)->where('academic_year', $year)
                ->max('end_date'),
        ];
    }

    /**
     * Tahun ajaran dan semester terpilih; bawaan mengikuti tanggal hari ini (Juli–Desember Ganjil).
     *
     * @return array{0: string, 1: Semester}
     */
    private function term(Request $request): array
    {
        $year = (string) $request->query('tahun');
        $today = today();

        if (preg_match('/^\d{4}\/\d{4}$/', $year) !== 1) {
            $start = $today->month >= 7 ? $today->year : $today->year - 1;
            $year = $start.'/'.($start + 1);
        }

        $semester = Semester::tryFrom((string) $request->query('semester'))
            ?? ($today->month >= 7 ? Semester::Odd : Semester::Even);

        return [$year, $semester];
    }

    private function month(Request $request): CarbonImmutable
    {
        $value = (string) $request->query('bulan');

        return preg_match('/^\d{4}-\d{2}$/', $value) === 1
            ? CarbonImmutable::createFromFormat('Y-m-d', $value.'-01')->startOfDay()
            : CarbonImmutable::parse(Carbon::today())->startOfMonth();
    }

    /**
     * @return array{tahun?: string, semester?: string}
     */
    private function termQuery(Request $request): array
    {
        return array_filter(['tahun' => $request->input('tahun'), 'semester' => $request->input('semester_view')]);
    }

    private function back(School $school, string $tab, string $year, Semester $semester): RedirectResponse
    {
        return to_route('admin.kesepakatan-kalender', ['sekolah' => $school->id, 'tahun' => $year, 'semester' => $semester->value, 'tab' => $tab]);
    }
}
