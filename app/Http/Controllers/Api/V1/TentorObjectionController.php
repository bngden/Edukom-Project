<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Payroll\PayrollObjections;
use App\Domain\Payroll\TutorPayslips;
use App\Domain\Tutor\CurrentTutor;
use App\Enums\ObjectionSubject;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\PayrollObjection;
use App\Models\Tutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * @group Tentor — Sanggahan honorarium
 */
class TentorObjectionController extends Controller
{
    /**
     * Sanggahan saya beserta statusnya
     */
    public function index(Request $request): JsonResponse
    {
        $t = self::tutor($request);
        $rows = PayrollObjection::query()->with(['period', 'tutor'])->where('tutor_id', $t->id)->orderByDesc('id')->get()->map(fn ($o) => TutorPayslips::objection($o))->all();

        return response()->json(['data' => $rows]);
    }

    /**
     * Ajukan sanggahan atas slip terbaru
     *
     * `subject` (sessions|rate|distance|bonus|adjustment), `reason`, `evidence_note` (opsional). Boleh atas honorarium yang sudah dibayar; 409 bila lewat batas atau masih ada sanggahan diproses.
     */
    public function store(Request $request, string $id): JsonResponse
    {
        $slip = TutorPayslips::own(self::tutor($request), $id);
        $d = $request->validate(['subject' => ['required', Rule::enum(ObjectionSubject::class)], 'reason' => ['required', 'string', 'max:2000'], 'evidence_note' => ['nullable', 'string', 'max:255']],
            [], ['subject' => 'hal yang disanggah', 'reason' => 'alasan', 'evidence_note' => 'bukti']);
        $o = PayrollObjections::submit($slip, ObjectionSubject::from($d['subject']), $d['reason'], $d['evidence_note'] ?? null);

        return response()->json(['data' => TutorPayslips::objection($o->load(['period', 'tutor']))], 201);
    }

    /**
     * Tarik sanggahan yang belum diputuskan
     */
    public function withdraw(Request $request, string $id): JsonResponse
    {
        $o = PayrollObjections::withdraw(TutorPayslips::ownObjection(self::tutor($request), $id));

        return response()->json(['data' => TutorPayslips::objection($o->load(['period', 'tutor']))]);
    }

    /**
     * Lengkapi informasi yang diminta Admin
     */
    public function info(Request $request, string $id): JsonResponse
    {
        $o = TutorPayslips::ownObjection(self::tutor($request), $id);
        $d = $request->validate(['info' => ['required', 'string', 'max:2000']], [], ['info' => 'informasi']);
        $o = PayrollObjections::provideInfo($o, $d['info']);

        return response()->json(['data' => TutorPayslips::objection($o->load(['period', 'tutor']))]);
    }

    private static function tutor(Request $request): Tutor
    {
        abort_unless($request->user()?->role === Role::Tentor, 403);

        return CurrentTutor::for($request->user());
    }
}
