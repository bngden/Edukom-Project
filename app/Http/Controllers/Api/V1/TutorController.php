<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Tutor\TutorDistances;
use App\Domain\Tutor\Tutors;
use App\Enums\DistanceSource;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ChangeTutorStatusRequest;
use App\Http\Requests\Api\V1\SetTutorDistanceRequest;
use App\Http\Requests\Api\V1\StoreTutorRequest;
use App\Http\Requests\Api\V1\UpdateTutorRequest;
use App\Http\Resources\V1\TutorResource;
use App\Http\Resources\V1\TutorStatusChangeResource;
use App\Models\School;
use App\Models\Tutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * @group Tentor
 *
 * Profil tentor, status keaktifan bertanggal berlaku, dan jarak domisili ke sekolah (AD-05).
 * Admin mengelola; Owner melihat tanpa alamat dan koordinat domisili.
 */
class TutorController extends Controller
{
    /**
     * Daftar tentor
     *
     * Saring `search` (nama, kode, atau kontak) dan `status=active|inactive|all` (default all).
     * Status dinilai pada `?on=YYYY-MM-DD` (default hari ini). 20 per halaman.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $on = $request->date('on') ?? today();
        $status = $request->query('status', 'all');

        $tutors = Tutor::query()
            ->search($request->query('search'))
            ->with('statusChanges')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        // Status dihitung dari riwayat, jadi penyaringannya dilakukan setelah data dimuat.
        if ($status !== 'all') {
            $tutors->setCollection(
                $tutors->getCollection()->filter(fn (Tutor $t) => $t->statusOn($on)->value === $status)->values(),
            );
        }

        return TutorResource::collection($tutors);
    }

    /**
     * Detail tentor
     *
     * Memuat seluruh riwayat perubahan status beserta Admin pengubahnya.
     */
    public function show(Tutor $tutor): TutorResource
    {
        return new TutorResource($tutor->load(['statusChanges.author', 'distances.school']));
    }

    /**
     * Tambah tentor
     *
     * Kode wajib unik; minimal satu kontak (telepon atau email) wajib ada (AC-ADM-05.1).
     * Pembuatan akun Tentor dan undangan aktivasi belum termasuk (lihat docs/PROGRESS.md).
     */
    public function store(StoreTutorRequest $request): JsonResponse
    {
        return (new TutorResource(Tutors::create($request->validated())))->response()->setStatusCode(201);
    }

    /**
     * Ubah profil tentor
     *
     * Nomor rekening tidak ikut tersimpan di riwayat perubahan; yang dicatat hanya bahwa
     * datanya berubah (AC-ADM-05.9).
     */
    public function update(UpdateTutorRequest $request, Tutor $tutor): TutorResource
    {
        return new TutorResource(Tutors::update($tutor, $request->validated()));
    }

    /**
     * Catat perubahan status keaktifan
     *
     * Status nonaktif wajib beralasan; alasan Cuti wajib menyertakan tanggal kembali dan tentor
     * otomatis aktif kembali pada tanggal itu (AC-ADM-05.4). Tanggal berlaku boleh mundur; dua
     * perubahan dengan tanggal berlaku sama ditolak (409 `STATUS_CHANGE_EXISTS`).
     */
    public function changeStatus(ChangeTutorStatusRequest $request, Tutor $tutor): JsonResponse
    {
        $change = Tutors::changeStatus($tutor, $request->validated());

        return (new TutorStatusChangeResource($change))->response()->setStatusCode(201);
    }

    /**
     * Kirim ulang undangan aktivasi
     *
     * Membuat tautan aktivasi baru (tautan lama tidak berlaku) dan mengirimnya ke surel tentor.
     * Akun yang sudah aktif ditolak 409 `ACCOUNT_ALREADY_ACTIVATED` (AC-AD-05.2).
     */
    public function resendInvitation(Tutor $tutor): TutorResource
    {
        return new TutorResource(Tutors::resendInvitation($tutor));
    }

    /**
     * Jarak tentor ke seluruh sekolah aktif
     *
     * Jarak yang belum diisi ditampilkan sebagai `null` dengan `estimate_km` berupa perkiraan
     * garis lurus — bukan jarak tempuh jalan (KU-01.3).
     */
    public function distances(Tutor $tutor): JsonResponse
    {
        $rows = TutorDistances::overviewFor($tutor);

        return response()->json([
            'data' => array_map(fn (array $row) => [
                'school_id' => $row['school']->id,
                'school_name' => $row['school']->name,
                'km' => $row['distance']?->km,
                'source' => $row['distance']?->source->value,
                'source_label' => $row['distance']?->source->label(),
                'determined_on' => $row['distance']?->determined_on->toDateString(),
                'estimate_km' => $row['estimate_km'],
                'available' => $row['distance'] !== null,
            ], $rows),
        ]);
    }

    /**
     * Simpan jarak tentor ke satu sekolah
     *
     * Diisi Admin dalam km (satu desimal). Dipakai sebagai acuan uang transportasi.
     */
    public function setDistance(SetTutorDistanceRequest $request, Tutor $tutor): JsonResponse
    {
        $school = School::query()->findOrFail($request->validated('school_id'));

        $distance = TutorDistances::set(
            $tutor,
            $school,
            (float) $request->validated('km'),
            DistanceSource::Manual,
            $request->validated('note'),
        );

        return response()->json([
            'data' => [
                'school_id' => $school->id,
                'school_name' => $school->name,
                'km' => $distance->km,
                'source' => $distance->source->value,
                'determined_on' => $distance->determined_on->toDateString(),
            ],
        ], 201);
    }

    /**
     * Hapus tentor
     *
     * Hanya bila belum punya riwayat apa pun; selain itu 409 `REFERENCE_IN_USE` dan tentor
     * hanya dapat dicatat nonaktif.
     */
    public function destroy(Tutor $tutor): Response
    {
        Tutors::delete($tutor);

        return response()->noContent();
    }
}
