<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Payroll\PayrollObjections;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RespondObjectionRequest;
use App\Models\PayrollObjection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Admin — Sanggahan Honorarium
 */
class PayrollObjectionController extends Controller
{
    /**
     * Daftar sanggahan
     *
     * `status` (pending, info_requested, rejected, proposed, settled, owner_rejected), `tutor_id`, `overdue=1` untuk yang lewat batas tanggapan.
     */
    public function index(Request $request): JsonResponse
    {
        $d = $request->validate(['status' => ['nullable', 'in:pending,info_requested,rejected,proposed,settled,owner_rejected,withdrawn'], 'tutor_id' => ['nullable', 'integer'], 'overdue' => ['nullable', 'boolean']]);

        return response()->json(['data' => PayrollObjections::query($d)->get()->map(fn ($o) => self::resource($o))->values()]);
    }

    /**
     * Rincian sanggahan
     *
     * Memuat periode, hal yang disanggah, alasan, bukti, dan slip yang disanggah.
     */
    public function show(PayrollObjection $objection): JsonResponse
    {
        return response()->json(['data' => self::resource($objection->load(['tutor:id,name', 'period', 'slip'])) + ['slip' => PayrollController::slip($objection->slip)]]);
    }

    /**
     * Tanggapi sanggahan
     *
     * `request_info`, `reject`, atau `accept` (wajib `amount` rupiah bertanda sebagai usulan penyesuaian kepada Owner; dicatat pada periode berjalan). `note` wajib.
     */
    public function respond(RespondObjectionRequest $request, PayrollObjection $objection): JsonResponse
    {
        $d = $request->validated();

        return response()->json(['data' => self::resource(PayrollObjections::respond($objection, $d['decision'], $d['note'], isset($d['amount']) ? (int) $d['amount'] : null)->refresh()->load(['tutor:id,name', 'period']))]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function resource(PayrollObjection $o): array
    {
        return ['id' => $o->id, 'status' => $o->status->value, 'status_label' => $o->status->label(), 'subject' => $o->subject->value, 'subject_label' => $o->subject->label(), 'tutor' => $o->tutor->name, 'tutor_id' => $o->tutor_id,
            'period' => $o->period->starts_on->format('Y-m'), 'reason' => $o->reason, 'evidence_note' => $o->evidence_note, 'extra_info' => $o->extra_info, 'due_at' => $o->due_at->toIso8601String(), 'overdue' => PayrollObjections::isOverdue($o),
            'decision_note' => $o->decision_note, 'proposed_amount' => $o->proposed_amount === null ? null : (int) $o->proposed_amount, 'target_period' => $o->targetPeriod?->starts_on->format('Y-m'), 'owner_note' => $o->owner_note];
    }
}
