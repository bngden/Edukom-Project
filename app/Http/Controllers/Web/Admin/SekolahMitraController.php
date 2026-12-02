<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\School\SchoolCooperations;
use App\Domain\School\SchoolDuplicates;
use App\Domain\School\Schools;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SchoolIndexRequest;
use App\Http\Requests\Web\Admin\CancelCooperationFormRequest;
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
        $regency = $request->validated('regency');

        $schools = School::query()
            ->search($search)
            ->when($status !== 'all', fn ($q) => $q->where('is_active', $status === 'active'))
            ->when(filled($regency), fn ($q) => $q->where('regency', $regency))
            // Halaman hanya menampilkan status dan periode kerja sama; jumlah MoU cukup di API.
            ->with('cooperations')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.sekolah-mitra.index', [
            'schools' => $schools,
            'status' => $status,
            'search' => $search,
            'regency' => $regency,
            // Daftar wilayah diambil dari data yang ada, bukan daftar tetap.
            'regencies' => School::query()->distinct()->orderBy('regency')->pluck('regency'),
            // Kandidat sekolah mirip tampil saat Admin mencari sebelum menambah (AC-AD-01.1).
            'duplicates' => filled($search) ? SchoolDuplicates::candidatesFor($search, $regency) : collect(),
            // Tombol tambah baru aktif setelah pencarian dijalankan (AC-ADM-01.1).
            'hasSearched' => $request->has('search'),
        ]);
    }

    public function show(School $school): View
    {
        return view('admin.sekolah-mitra.show', [
            'school' => $school->load(['cooperations.mous.uploader']),
            'canDelete' => Schools::canDelete($school),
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

    public function cancelCooperation(CancelCooperationFormRequest $request, School $school, SchoolCooperation $cooperation): RedirectResponse
    {
        SchoolCooperations::cancel($cooperation, (string) $request->validated('reason'));

        return back()->with('status', 'Kerja sama dibatalkan.');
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
}
