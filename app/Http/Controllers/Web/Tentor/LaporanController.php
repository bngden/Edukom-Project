<?php

namespace App\Http\Controllers\Web\Tentor;

use App\Domain\Reporting\TutorReports;
use App\Domain\Tutor\CurrentTutor;
use App\Domain\Tutor\TutorAssessments;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function show(Request $request, int $meeting): View
    {
        $tutor = CurrentTutor::for($request->user());
        $m = CurrentTutor::meeting($tutor, $meeting)->load('school:id,name', 'group:id,name', 'program:id,name');

        return view('tentor.laporan', ['m' => $m, 'f' => TutorReports::form($m, $tutor), 'as' => TutorAssessments::show($m, $tutor)]);
    }
}
