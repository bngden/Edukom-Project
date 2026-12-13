<?php

namespace App\Http\Controllers\Web\Tentor;

use App\Domain\Attendance\TutorClarifications;
use App\Domain\Policy\PolicyParameters;
use App\Domain\Tutor\CurrentTutor;
use App\Enums\CorrectionKind;
use App\Http\Controllers\Api\V1\TentorCorrectionController;
use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KoreksiController extends Controller
{
    public function index(Request $request): View
    {
        $tutor = CurrentTutor::for($request->user());
        $days = (int) (app(PolicyParameters::class)->getOrNull('attendance_correction_deadline_days') ?? 60);
        $meetings = CurrentTutor::meetings($tutor)->with('school:id,name')->whereDate('date', '<=', today())->whereDate('date', '>=', today()->subDays($days))
            ->orderByDesc('date')->orderBy('starts_at')->limit(60)->get();

        return view('tentor.koreksi', [
            'meetings' => $meetings,
            'kinds' => collect(CorrectionKind::cases())->mapWithKeys(fn ($k) => [$k->value => $k->label()])->all(),
            'corrections' => AttendanceCorrection::query()->with('meeting.school:id,name')->where('tutor_id', $tutor->id)->orderByDesc('id')->limit(50)->get()->map(fn ($c) => TentorCorrectionController::resource($c)),
            'clarifications' => TutorClarifications::pending($tutor)->map(fn ($a) => TutorClarifications::resource($a)),
            'deadline_days' => $days,
        ]);
    }
}
