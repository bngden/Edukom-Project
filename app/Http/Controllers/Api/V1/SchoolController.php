<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\School\SchoolDuplicates;
use App\Domain\School\Schools;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DeactivateSchoolRequest;
use App\Http\Requests\Api\V1\SchoolIndexRequest;
use App\Http\Requests\Api\V1\StoreSchoolRequest;
use App\Http\Requests\Api\V1\UpdateSchoolRequest;
use App\Http\Resources\V1\SchoolResource;
use App\Models\Meeting;
use App\Models\School;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * @group Sekolah Mitra
 *
 * Admin mengelola profil sekolah mitra (AD-01); Owner dapat melihat. Peran lain 403.
 */
class SchoolController extends Controller
{
    /**
     * Daftar sekolah
     *
     * Saring `search` (NPSN sama persis atau nama mengandung kata, AC-AD-01.1), `regency`, dan
     * `status=active|inactive|all` (default active). 20 per halaman, urut nama.
     */
    public function index(SchoolIndexRequest $request): AnonymousResourceCollection
    {
        $status = $request->validated('status', 'active');

        $schools = School::query()
            ->search($request->validated('search'))
            ->when($status !== 'all', fn ($q) => $q->where('is_active', $status === 'active'))
            ->when($request->validated('regency'), fn ($q, $r) => $q->where('regency', $r))
            ->with(['cooperations' => fn ($q) => $q->withCount('mous')])
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return SchoolResource::collection($schools);
    }

    /**
     * Cari sekolah yang berpotensi sama
     *
     * Dipakai sebelum membuat profil baru (AC-AD-01.1). Mengembalikan kandidat mirip beserta
     * nilai kemiripan; NPSN yang sudah terdaftar ditolak oleh validasi saat menyimpan.
     */
    public function duplicates(SchoolIndexRequest $request): JsonResponse
    {
        $candidates = SchoolDuplicates::candidatesFor(
            (string) $request->validated('search'),
            $request->validated('regency'),
        );

        return response()->json([
            'data' => $candidates->map(fn (School $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'npsn' => $s->npsn,
                'regency' => $s->regency,
                'is_active' => $s->is_active,
                'similarity' => $s->similarity,
                // same_name: nama identik setelah disamakan; similar_name: beda ≤ 2 huruf, kabupaten/kota sama.
                'match_reason' => $s->match_reason,
            ])->all(),
        ]);
    }

    /**
     * Detail sekolah
     *
     * Memuat seluruh catatan kerja sama beserta versi MoU-nya.
     */
    public function show(School $school): SchoolResource
    {
        return new SchoolResource($school->load(['cooperations.mous.uploader']));
    }

    /**
     * Tambah sekolah
     *
     * NPSN yang sudah terdaftar ditolak (AC-AD-01.2). Bila ada sekolah mirip dan Admin tetap
     * melanjutkan, `duplicate_override_reason` wajib diisi dan tercatat di riwayat perubahan.
     */
    public function store(StoreSchoolRequest $request): JsonResponse
    {
        $data = $request->validated();
        $reason = $data['duplicate_override_reason'] ?? null;
        unset($data['duplicate_override_reason']);

        $school = Schools::create($data, $reason);

        return (new SchoolResource($school))->response()->setStatusCode(201);
    }

    /**
     * Ubah profil sekolah
     *
     * Perubahan titik lokasi dan batas area langsung menjadi acuan presensi tentor serta
     * serah terima perangkat, dan dicatat tersendiri di riwayat perubahan (AC-AD-01.3).
     */
    public function update(UpdateSchoolRequest $request, School $school): SchoolResource
    {
        return new SchoolResource(Schools::update($school, $request->validated()));
    }

    /**
     * Pertemuan mendatang sekolah
     *
     * Pertemuan yang tanggalnya belum lewat dan belum dibatalkan, untuk ditinjau Admin sebelum
     * menonaktifkan sekolah (AC-AD-01.12). Maksimal 100, urut tanggal.
     */
    public function upcomingMeetings(School $school): JsonResponse
    {
        return response()->json([
            'data' => Schools::upcomingMeetings($school)->map(fn (Meeting $m) => [
                'id' => $m->id,
                'date' => $m->date->toDateString(),
                'time_label' => $m->timeLabel(),
                'group_name' => $m->group?->name,
                'status' => $m->status->value,
                'status_label' => $m->status->label(),
            ])->all(),
        ]);
    }

    /**
     * Nonaktifkan sekolah
     *
     * Alasan wajib. Sekolah tidak dihapus agar riwayat pembelajaran tetap utuh, dan Pertemuan
     * mendatang tidak diubah otomatis (AC-AD-01.12).
     */
    public function deactivate(DeactivateSchoolRequest $request, School $school): SchoolResource
    {
        Schools::deactivate($school, (string) $request->validated('reason'));

        return new SchoolResource($school->refresh());
    }

    /**
     * Aktifkan kembali sekolah
     */
    public function activate(School $school): SchoolResource
    {
        Schools::activate($school);

        return new SchoolResource($school->refresh());
    }

    /**
     * Hapus sekolah
     *
     * Hanya bila belum punya kerja sama atau data terkait; selain itu 409 `REFERENCE_IN_USE`
     * dan sekolah hanya dapat dinonaktifkan (AC-AD-01.9).
     */
    public function destroy(School $school): Response
    {
        Schools::delete($school);

        return response()->noContent();
    }
}
