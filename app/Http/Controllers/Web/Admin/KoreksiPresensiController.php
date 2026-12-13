<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Attendance\AttendanceCorrections;
use App\Domain\Attendance\Attendances;
use App\Enums\CorrectionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DecideCorrectionRequest;
use App\Models\AttendanceCorrection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Koreksi presensi (AD-21).
 */
class KoreksiPresensiController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), ['all', ...array_map(fn ($s) => $s->value, CorrectionStatus::cases())], true) ? $request->query('status') : 'open';

        return view('admin.koreksi-presensi', ['items' => AttendanceCorrections::queue($status)->paginate(15)->withQueryString(), 'status' => $status, 'statuses' => CorrectionStatus::cases()]);
    }

    public function show(AttendanceCorrection $correction): View
    {
        $correction->load(['meeting.school:id,name', 'meeting.group:id,name', 'meeting.program:id,name', 'tutor:id,name', 'attendance']);

        return view('admin.koreksi-presensi-detail', ['c' => $correction, 'attempts' => Attendances::attemptsFor($correction->meeting_id, $correction->tutor_id)]);
    }

    public function decide(DecideCorrectionRequest $request, AttendanceCorrection $correction): RedirectResponse
    {
        $d = $request->validated();
        $c = AttendanceCorrections::decide($correction, $d['decision'], $d['note'], $d['corrected_check_out'] ?? null);

        return redirect()->route('admin.koreksi-presensi')->with('status', 'Keputusan disimpan: '.$c->status->label().'.');
    }
}
