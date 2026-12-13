<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Attendance\AttendanceCorrections;
use App\Domain\Attendance\TutorClarifications;
use App\Domain\Tutor\CurrentTutor;
use App\Enums\CorrectionKind;
use App\Enums\CorrectionStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Tutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * @group Tentor — Koreksi presensi dan klarifikasi
 */
class TentorCorrectionController extends Controller
{
    /**
     * Pengajuan koreksi saya (terbaru dahulu) dan sesi yang menunggu klarifikasi
     */
    public function index(Request $request): JsonResponse
    {
        $tutor = self::tutor($request);

        return response()->json(['data' => [
            'corrections' => AttendanceCorrection::query()->with('meeting.school:id,name')->where('tutor_id', $tutor->id)->orderByDesc('id')->limit(100)->get()->map(fn ($c) => self::resource($c))->values(),
            'clarifications' => TutorClarifications::pending($tutor)->map(fn ($a) => TutorClarifications::resource($a))->values(),
        ]]);
    }

    /**
     * Ajukan koreksi untuk satu atau beberapa sesi pada hari yang sama (multipart bila membawa bukti)
     *
     * 409 `CORRECTION_ALREADY_ACTIVE` bila sesi sudah punya pengajuan aktif; 409 `CORRECTION_DEADLINE_PASSED`; 423 periode ditutup.
     */
    public function store(Request $request): JsonResponse
    {
        $tutor = self::tutor($request);
        $d = $request->validate([
            'meeting_ids' => ['required', 'array', 'min:1', 'max:10'], 'meeting_ids.*' => ['integer'],
            'kind' => ['required', Rule::enum(CorrectionKind::class)], 'reason' => ['required', 'string', 'max:2000'],
            'school_sheet_attached' => ['sometimes', 'boolean'], 'evidence' => ['nullable', 'file'],
        ]);
        $meetings = collect($d['meeting_ids'])->unique()->map(fn ($id) => CurrentTutor::meeting($tutor, $id))->values()->all();
        $rows = AttendanceCorrections::submitMany($meetings, $tutor, ['kind' => CorrectionKind::from($d['kind']), 'reason' => $d['reason'], 'school_sheet_attached' => $request->boolean('school_sheet_attached')], $request->file('evidence'));

        return response()->json(['data' => collect($rows)->map(fn ($c) => self::resource($c->load('meeting.school:id,name')))->values()], 201);
    }

    /**
     * Tarik pengajuan yang belum diputuskan
     */
    public function withdraw(Request $request, string $correction): JsonResponse
    {
        $c = self::own($request, $correction);

        return response()->json(['data' => self::resource(AttendanceCorrections::withdraw($c)->load('meeting.school:id,name'))]);
    }

    /**
     * Lengkapi informasi yang diminta Admin (boleh disertai unggah ulang bukti, dibatasi `correction_reupload_limit`)
     */
    public function info(Request $request, string $correction): JsonResponse
    {
        $c = self::own($request, $correction);
        $d = $request->validate(['info' => ['required', 'string', 'max:2000'], 'evidence' => ['nullable', 'file']]);
        if ($request->hasFile('evidence') && $c->status->value === 'info_requested') {
            AttendanceCorrections::reuploadEvidence($c, $request->file('evidence'));
        }

        return response()->json(['data' => self::resource(AttendanceCorrections::provideInfo($c->refresh(), $d['info'])->load('meeting.school:id,name'))]);
    }

    /**
     * Isi alasan pada sesi berstatus Perlu Klarifikasi
     */
    public function clarify(Request $request, string $attendance): JsonResponse
    {
        abort_unless(ctype_digit($attendance), 404);
        $tutor = self::tutor($request);
        $a = Attendance::query()->with(['meeting.school:id,name', 'tutor'])->where('tutor_id', $tutor->id)->whereKey($attendance)->firstOrFail();
        $d = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        TutorClarifications::submit($a, $d['reason']);

        return response()->json(['data' => ['attendance_id' => $a->id, 'late_reason' => $a->late_reason]]);
    }

    private static function tutor(Request $request): Tutor
    {
        abort_unless($request->user()?->role === Role::Tentor, 403);

        return CurrentTutor::for($request->user());
    }

    private static function own(Request $request, string $id): AttendanceCorrection
    {
        abort_unless(ctype_digit($id), 404);
        $tutor = self::tutor($request);

        return AttendanceCorrection::query()->with(['meeting.school:id,name', 'tutor'])->where('tutor_id', $tutor->id)->whereKey($id)->firstOrFail();
    }

    /** @return array<string, mixed> */
    public static function resource(AttendanceCorrection $c): array
    {
        return ['id' => $c->id, 'group_key' => $c->group_key, 'meeting_id' => $c->meeting_id, 'date' => $c->meeting->date->toDateString(), 'school' => $c->meeting->school->name,
            'status' => $c->status->value, 'status_label' => $c->status->label(), 'kind' => $c->kind->value, 'kind_label' => $c->kind->label(), 'reason' => $c->reason,
            'evidence_name' => $c->evidence_name, 'decision_note' => $c->decision_note, 'extra_info' => $c->extra_info, 'can_withdraw' => in_array($c->status, CorrectionStatus::open(), true),
            'needs_info' => $c->status === CorrectionStatus::InfoRequested, 'submitted_at' => $c->submitted_at->toIso8601String()];
    }
}
