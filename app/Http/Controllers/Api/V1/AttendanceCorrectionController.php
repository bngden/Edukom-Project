<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Attendance\AttendanceCorrections;
use App\Domain\Attendance\Attendances;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DecideCorrectionRequest;
use App\Models\AttendanceCorrection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Admin — Koreksi Presensi
 */
class AttendanceCorrectionController extends Controller
{
    /**
     * Antrean koreksi presensi
     *
     * `status`: open (bawaan), all, pending, info_requested, accepted, rejected.
     */
    public function index(Request $request): JsonResponse
    {
        $d = $request->validate(['status' => ['nullable', 'in:open,all,pending,info_requested,accepted,rejected,withdrawn'], 'tutor_id' => ['nullable', 'integer']]);

        return response()->json(['data' => AttendanceCorrections::queue($d['status'] ?? 'open', $d['tutor_id'] ?? null)->get()->map(fn ($c) => self::resource($c))->values()]);
    }

    /**
     * Rincian pengajuan
     *
     * Memuat alasan, bukti, penanda lembar fisik, data presensi, dan catatan percobaan.
     */
    public function show(AttendanceCorrection $correction): JsonResponse
    {
        $correction->load(['meeting.school:id,name', 'meeting.group:id,name', 'meeting.program:id,name', 'tutor:id,name', 'attendance']);
        $attempts = Attendances::attemptsFor($correction->meeting_id, $correction->tutor_id);

        return response()->json(['data' => self::resource($correction) + ['attempts' => $attempts->map(fn ($t) => ['type' => $t->type, 'attempted_at' => $t->attempted_at->toIso8601String(), 'accepted' => $t->accepted, 'reject_reason' => $t->reject_reason])->values()]]);
    }

    /**
     * Putuskan pengajuan
     *
     * `accepted` (lupa presensi pulang wajib `corrected_check_out` HH:MM), `rejected`, atau `info_requested`; `note` wajib.
     */
    public function decide(DecideCorrectionRequest $request, AttendanceCorrection $correction): JsonResponse
    {
        $d = $request->validated();

        return response()->json(['data' => self::resource(AttendanceCorrections::decide($correction, $d['decision'], $d['note'], $d['corrected_check_out'] ?? null)->refresh()->load(['meeting.school:id,name', 'tutor:id,name']))]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function resource(AttendanceCorrection $c): array
    {
        return ['id' => $c->id, 'status' => $c->status->value, 'status_label' => $c->status->label(), 'kind' => $c->kind->value, 'kind_label' => $c->kind->label(), 'reason' => $c->reason,
            'has_evidence' => $c->evidence_path !== null, 'school_sheet_attached' => $c->school_sheet_attached, 'extra_info' => $c->extra_info, 'decision_note' => $c->decision_note,
            'submitted_at' => $c->submitted_at->toIso8601String(), 'tutor' => $c->tutor->name, 'school' => $c->meeting->school->name, 'date' => $c->meeting->date->toDateString(), 'session' => $c->meeting->timeLabel(),
            'attendance' => $c->attendance ? ['check_in_at' => $c->attendance->check_in_at?->format('H:i'), 'check_out_at' => $c->attendance->check_out_at?->format('H:i'),
                'corrected_check_out_at' => $c->attendance->corrected_check_out_at?->format('H:i'), 'corrected' => $c->attendance->corrected, 'status' => $c->attendance->status->value] : null];
    }
}
