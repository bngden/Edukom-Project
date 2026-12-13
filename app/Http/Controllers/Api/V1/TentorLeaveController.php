<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Files\FileRules;
use App\Domain\Replacement\LeaveHistory;
use App\Domain\Replacement\LeaveRequests;
use App\Domain\Replacement\TutorSubstitutes;
use App\Domain\Tutor\CurrentTutor;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\Tutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @group Tentor — Izin
 */
class TentorLeaveController extends Controller
{
    /**
     * Pengajuan izin saya (terbaru dahulu)
     */
    public function index(Request $request): JsonResponse
    {
        $tutor = self::tutor($request);

        return response()->json(['data' => LeaveRequest::query()->with('cases.meeting.school:id,name')->where('tutor_id', $tutor->id)->orderByDesc('id')->limit(100)->get()->map(fn ($l) => LeaveRequests::resource($l))->values()]);
    }

    /**
     * Riwayat izin dan penggantian saya
     *
     * Tiga bagian: `leaves` (izin yang saya ajukan), `replaced` (Pertemuan saya yang digantikan), `substituting` (Pertemuan yang saya gantikan). Hanya data milik sendiri.
     */
    public function history(Request $request): JsonResponse
    {
        return response()->json(['data' => LeaveHistory::for(self::tutor($request))]);
    }

    /**
     * Ajukan izin untuk satu atau beberapa Pertemuan (multipart bila membawa lampiran)
     *
     * Jenis terencana atau mendesak ditentukan server dari batas izin terencana. Izin sakit mendesak wajib membawa surat dokter (`attachment`).
     * 409 `MEETING_STARTED`, `LEAVE_ALREADY_ACTIVE`, `SUBSTITUTE_CANNOT_LEAVE`.
     */
    public function store(Request $request): JsonResponse
    {
        $tutor = self::tutor($request);
        $d = $request->validate(['meeting_ids' => ['required', 'array', 'min:1', 'max:30'], 'meeting_ids.*' => ['integer'], 'reason' => ['required', 'string', 'max:2000'],
            'reason_type' => ['required', 'in:sick,other'], 'attachment' => ['nullable', 'file']]);
        $meetings = collect($d['meeting_ids'])->unique()->map(fn ($id) => CurrentTutor::meeting($tutor, $id))->values()->all();
        $leave = LeaveRequests::submit($tutor, $meetings, $d['reason'], $d['reason_type'], $request->file('attachment'));

        return response()->json(['data' => LeaveRequests::resource($leave)], 201);
    }

    /**
     * Tarik pengajuan yang belum disetujui
     */
    public function withdraw(Request $request, string $leave): JsonResponse
    {
        return response()->json(['data' => LeaveRequests::resource(LeaveRequests::withdraw(self::own($request, $leave)))]);
    }

    /**
     * Calon pengganti untuk izin saya
     *
     * Hanya nama, ketersediaan, perkiraan jarak, dan peringatan jeda antarsekolah; tanpa alamat atau koordinat calon.
     */
    public function candidates(Request $request, string $leave): JsonResponse
    {
        $l = self::own($request, $leave);

        return response()->json(['data' => TutorSubstitutes::candidates($l), 'requests' => TutorSubstitutes::requests($l), 'is_urgent' => $l->kind->value === 'urgent']);
    }

    /**
     * Kirim permintaan kesediaan kepada calon
     *
     * Izin terencana: satu calon pada satu waktu (409 `REQUEST_PENDING`). Izin mendesak: beberapa calon sekaligus; yang pertama menerima dipakai.
     */
    public function substituteRequest(Request $request, string $leave): JsonResponse
    {
        $l = self::own($request, $leave);
        $d = $request->validate(['candidate_tutor_id' => ['required', 'integer']]);
        $candidate = Tutor::query()->findOrFail($d['candidate_tutor_id']);

        return response()->json(['data' => TutorSubstitutes::send($l, $candidate)], 201);
    }

    /**
     * Tandai tanpa pengganti
     */
    public function noSubstitute(Request $request, string $leave): JsonResponse
    {
        $d = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);

        return response()->json(['data' => LeaveRequests::resource(TutorSubstitutes::markNoSubstitute(self::own($request, $leave), $d['note'] ?? null))]);
    }

    private static function tutor(Request $request): Tutor
    {
        abort_unless($request->user()?->role === Role::Tentor, 403);

        return CurrentTutor::for($request->user());
    }

    private static function own(Request $request, string $id): LeaveRequest
    {
        abort_unless(ctype_digit($id), 404);

        return LeaveRequest::query()->where('tutor_id', self::tutor($request)->id)->whereKey($id)->firstOrFail();
    }

    /**
     * Unduh lampiran izin (surat dokter): hanya Admin dan Owner (AD-38)
     */
    public function attachment(Request $request, string $leave): StreamedResponse
    {
        abort_unless($request->user() !== null && FileRules::canOpenHealthFile($request->user()), 403);
        abort_unless(ctype_digit($leave), 404);
        $l = LeaveRequest::query()->whereKey($leave)->firstOrFail();
        abort_unless($l->attachment_path !== null && Storage::exists($l->attachment_path), 404);

        return Storage::download($l->attachment_path, $l->attachment_name ?: 'lampiran-izin');
    }
}
