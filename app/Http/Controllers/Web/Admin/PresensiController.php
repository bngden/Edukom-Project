<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Attendance\Attendances;
use App\Domain\Attendance\AttendanceValidation;
use App\Enums\AttendanceStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\BulkDecideAttendanceRequest;
use App\Http\Requests\Api\V1\DecideAttendanceRequest;
use App\Http\Requests\Api\V1\ListAttendancesRequest;
use App\Models\Attendance;
use App\Models\School;
use App\Models\Tutor;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Presensi harian (AD-20).
 */
class PresensiController extends Controller
{
    public function index(ListAttendancesRequest $request): View
    {
        $filters = $request->validated();

        return view('admin.presensi', [
            'rows' => Attendances::rows($filters),
            'filters' => $filters + ['date' => today()->toDateString(), 'to' => null, 'school_id' => null, 'tutor_id' => null, 'status' => null, 'flag' => null],
            'schools' => School::query()->orderBy('name')->get(['id', 'name']),
            'tutors' => Tutor::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => AttendanceStatus::cases(),
            'flags' => Attendances::FLAGS,
        ]);
    }

    public function show(Attendance $attendance): View
    {
        $attendance->load(['meeting.school:id,name', 'meeting.group:id,name', 'meeting.program:id,name', 'tutor:id,name']);

        return view('admin.presensi-detail', ['a' => $attendance, 'attempts' => Attendances::attempts($attendance), 'flags' => Attendances::flags($attendance), 'labels' => Attendances::FLAGS, 'report' => AttendanceValidation::reportFor($attendance)]);
    }

    public function autoValidate(ListAttendancesRequest $request): RedirectResponse
    {
        $r = AttendanceValidation::run($request->validated());

        return back()->with('status', "{$r['validated']} presensi disahkan otomatis, {$r['needs_clarification']} perlu klarifikasi.");
    }

    public function decide(DecideAttendanceRequest $request, Attendance $attendance): RedirectResponse
    {
        $d = $request->validated();
        $a = AttendanceValidation::decide($attendance, $d['decision'], $d['note'], $d['expected_status'] ?? null);

        return redirect()->route('admin.presensi', ['date' => $attendance->meeting->date->toDateString()])->with('status', 'Presensi ditetapkan: '.$a->status->label().'.');
    }

    public function bulkDecide(BulkDecideAttendanceRequest $request): RedirectResponse
    {
        $d = $request->validated();
        $n = 0;
        foreach (Attendance::query()->whereIn('id', $d['ids'])->whereIn('status', ['pending', 'absent'])->get() as $a) {
            try {
                AttendanceValidation::decide($a, $d['decision'], $d['note'], $a->status->value);
                $n++;
            } catch (ApiException) {
                // dilewati: periode terkunci atau status berubah
            }
        }

        return back()->with('status', "{$n} presensi ditetapkan.");
    }
}
