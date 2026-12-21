<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Policy\PolicyParameters;
use App\Domain\School\Regencies;
use App\Domain\School\SchoolCooperations;
use App\Domain\School\SchoolDuplicates;
use App\Domain\School\Schools;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SchoolIndexRequest;
use App\Http\Requests\Web\Admin\DeactivateSchoolFormRequest;
use App\Http\Requests\Web\Admin\StoreCooperationFormRequest;
use App\Http\Requests\Web\Admin\StoreMouFormRequest;
use App\Http\Requests\Web\Admin\StoreSchoolFormRequest;
use App\Http\Requests\Web\Admin\UpdateCooperationFormRequest;
use App\Http\Requests\Web\Admin\UpdateSchoolFormRequest;
use App\Models\School;
use App\Models\SchoolCooperation;
use App\Models\SchoolCooperationMou;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Halaman Sekolah Mitra (AD-01). Memakai Action domain yang sama dengan API.
 */
class SekolahMitraController extends Controller
{
    public function index(SchoolIndexRequest $request): View
    {
        $status = $request->validated('status', 'active');
        $search = $request->validated('search');
        $regency = Regencies::normalize($request->validated('regency'));
        $showTest = $request->boolean('show_test');

        // Data uji ("UJI ...") disembunyikan kecuali Admin menyalakan saklar tampilkannya.
        $base = fn () => School::query()
            ->when(! $showTest, fn ($q) => $q->withoutTestData())
            ->when($status !== 'all', fn ($q) => $q->where('is_active', $status === 'active'));

        $schools = $base()
            ->search($search)
            ->when(filled($regency), fn ($q) => $q->where('regency', $regency))
            ->with(['cooperations' => fn ($q) => $q->withCount('mous')])
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.sekolah-mitra.index', [
            'schools' => $schools,
            'status' => $status,
            'search' => $search,
            'regency' => $regency,
            'showTest' => $showTest,
            // Total mengikuti status (aktif/nonaktif/semua), terpisah dari pencarian dan filter wilayah.
            'totalSchools' => $base()->count(),
            // Wilayah baku DIY ditambah wilayah lain yang sudah ada di data.
            'regencies' => Regencies::options(School::query()->distinct()->pluck('regency')),
            // Kandidat sekolah mirip tampil saat Admin mencari sebelum menambah (AC-AD-01.1).
            'duplicates' => filled($search) ? SchoolDuplicates::candidatesFor($search, $regency) : collect(),
            // Tombol tambah baru aktif setelah pencarian dijalankan (AC-ADM-01.1).
            'hasSearched' => $request->has('search'),
            'defaultRadius' => self::defaultRadius(),
        ]);
    }

    public function show(School $school): View
    {
        return view('admin.sekolah-mitra.show', [
            'school' => $school->load(['cooperations.mous.uploader']),
            'canDelete' => Schools::canDelete($school),
            // Ditinjau Admin sebelum menonaktifkan sekolah (AC-AD-01.12).
            'upcomingMeetings' => $school->is_active ? Schools::upcomingMeetings($school) : collect(),
            'academicYears' => self::academicYearOptions(),
            'defaultRadius' => self::defaultRadius(),
        ]);
    }

    public function store(StoreSchoolFormRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $reason = $data['duplicate_override_reason'] ?? null;
        unset($data['duplicate_override_reason']);

        $school = Schools::create($data, $reason);

        return to_route('admin.sekolah-mitra.show', $school)->with('status', "Sekolah \"{$school->name}\" ditambahkan.");
    }

    public function update(UpdateSchoolFormRequest $request, School $school): RedirectResponse
    {
        Schools::update($school, $request->validated());

        return back()->with('status', 'Profil sekolah disimpan.');
    }

    public function deactivate(DeactivateSchoolFormRequest $request, School $school): RedirectResponse
    {
        Schools::deactivate($school, (string) $request->validated('reason'));

        return back()->with('status', 'Sekolah dinonaktifkan.');
    }

    public function activate(School $school): RedirectResponse
    {
        Schools::activate($school);

        return back()->with('status', 'Sekolah diaktifkan kembali.');
    }

    public function destroy(School $school): RedirectResponse
    {
        Schools::delete($school);

        return to_route('admin.sekolah-mitra')->with('status', 'Sekolah dihapus.');
    }

    public function storeCooperation(StoreCooperationFormRequest $request, School $school): RedirectResponse
    {
        SchoolCooperations::create(
            $school,
            $request->safe()->except(['mou', 'mou_note']),
            $request->file('mou'),
            $request->validated('mou_note'),
        );

        return back()->with('status', 'Catatan kerja sama ditambahkan.');
    }

    public function updateCooperation(UpdateCooperationFormRequest $request, School $school, SchoolCooperation $cooperation): RedirectResponse
    {
        SchoolCooperations::update($cooperation, $request->validated());

        return back()->with('status', 'Catatan kerja sama disimpan.');
    }

    public function storeMou(StoreMouFormRequest $request, School $school, SchoolCooperation $cooperation): RedirectResponse
    {
        $mou = SchoolCooperations::addMou($cooperation, $request->file('mou'), $request->validated('note'));

        return back()->with('status', "MoU versi {$mou->version} diunggah.");
    }

    public function downloadMou(School $school, SchoolCooperation $cooperation, SchoolCooperationMou $mou): StreamedResponse
    {
        abort_unless($mou->school_cooperation_id === $cooperation->id, 404);
        abort_unless(Storage::exists($mou->file_path), 404);

        return Storage::download($mou->file_path, $mou->original_name);
    }

    /**
     * Radius awal dari parameter Owner, ditampilkan di peta bila Admin belum mengisi radius (AC-AD-01.4).
     */
    private static function defaultRadius(): ?int
    {
        $value = app(PolicyParameters::class)->getOrNull('default_school_radius_meters');

        return $value === null ? null : (int) $value;
    }

    /**
     * Pilihan tahun ajaran beserta tanggal awal dan akhirnya, untuk mengisi otomatis tanggal
     * kerja sama di form (AC-AD-01.5): tahun ajaran lalu, berjalan, dan dua berikutnya.
     *
     * @return array<string, array{start: string, end: string}>
     */
    private static function academicYearOptions(): array
    {
        $current = today()->month >= 7 ? today()->year : today()->year - 1;

        return collect(range($current - 1, $current + 2))
            ->mapWithKeys(function (int $year) {
                $label = $year.'/'.($year + 1);
                [$start, $end] = SchoolCooperations::academicYearBounds($label);

                return [$label => ['start' => $start->toDateString(), 'end' => $end->toDateString()]];
            })
            ->all();
    }
}
