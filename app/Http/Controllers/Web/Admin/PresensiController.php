<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Attendance\Attendances;
use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListAttendancesRequest;
use App\Models\Attendance;
use App\Models\School;
use App\Models\Tutor;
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

        return view('admin.presensi-detail', ['a' => $attendance, 'attempts' => Attendances::attempts($attendance), 'flags' => Attendances::flags($attendance), 'labels' => Attendances::FLAGS]);
    }
}
