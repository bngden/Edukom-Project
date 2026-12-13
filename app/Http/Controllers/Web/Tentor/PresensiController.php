<?php

namespace App\Http\Controllers\Web\Tentor;

use App\Domain\Attendance\AttendanceCheckIns;
use App\Domain\Tutor\CurrentTutor;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PresensiController extends Controller
{
    public function index(Request $request): View
    {
        $tutor = CurrentTutor::for($request->user());

        return view('tentor.presensi', ['sessions' => AttendanceCheckIns::today($tutor), 'history' => AttendanceCheckIns::history($tutor, 30)]);
    }
}
