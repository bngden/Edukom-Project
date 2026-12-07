<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Program\Programs;
use App\Domain\Reference\ReferenceUsage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreProgramRequest;
use App\Http\Requests\Api\V1\UpdateProgramRequest;
use App\Http\Resources\V1\ProgramResource;
use App\Models\Program;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * @group Program Pembelajaran
 *
 * Katalog program dan penetapannya per sekolah dan semester (AD-03). Admin mengelola; Owner melihat.
 */
class ProgramController extends Controller
{
    /**
     * Daftar katalog program
     *
     * Saring `status=active|inactive|all` (default active) dan `search` (kode atau nama).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $status = $request->query('status', 'active');
        $search = $request->query('search');

        $like = '%'.addcslashes((string) $search, '%_\\').'%';

        $programs = Program::query()
            ->when($status !== 'all', fn ($q) => $q->where('is_active', $status === 'active'))
            ->when(filled($search), fn ($q) => $q->where(fn ($w) => $w
                ->where('code', 'like', $like)
                ->orWhere('name', 'like', $like)))
            ->orderBy('code')
            ->get();

        $usage = ReferenceUsage::countsFor(Program::class, $programs->modelKeys());
        $programs->each(fn (Program $p) => $p->usage_count = $usage[$p->id]);

        return ProgramResource::collection($programs);
    }

    /**
     * Tambah program ke katalog
     *
     * Kode wajib unik; tingkat minimum tidak boleh lebih besar dari maksimum; jumlah pertemuan
     * wajib bilangan bulat positif (AC-ADM-03.1).
     */
    public function store(StoreProgramRequest $request): JsonResponse
    {
        return (new ProgramResource(Programs::create($request->validated())))->response()->setStatusCode(201);
    }

    /**
     * Ubah program
     */
    public function update(UpdateProgramRequest $request, Program $program): ProgramResource
    {
        return new ProgramResource(Programs::update($program, $request->validated()));
    }

    /**
     * Nonaktifkan program
     *
     * Program nonaktif tidak dapat dipilih pada penetapan baru (AC-ADM-03.1).
     */
    public function deactivate(Request $request, Program $program): ProgramResource
    {
        Programs::deactivate($program, $request->string('reason')->value() ?: null);

        return new ProgramResource($program->refresh());
    }

    /**
     * Aktifkan kembali program
     */
    public function activate(Program $program): ProgramResource
    {
        Programs::activate($program);

        return new ProgramResource($program->refresh());
    }

    /**
     * Hapus program
     *
     * Hanya bila belum pernah dipakai; selain itu 409 `REFERENCE_IN_USE`.
     */
    public function destroy(Program $program): Response
    {
        Programs::delete($program);

        return response()->noContent();
    }
}
