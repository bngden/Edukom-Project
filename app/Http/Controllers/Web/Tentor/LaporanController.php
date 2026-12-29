<?php

namespace App\Http\Controllers\Web\Tentor;

use App\Domain\Reporting\TutorReports;
use App\Domain\Students\StudentGrades;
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

        // Nilai mingguan memakai data baru (StudentGrades) pada pekan Pertemuan ini; kegiatan penilaian lama tetap ditampilkan bila ada.
        $week = StudentGrades::weekStart($m->date);
        $students = StudentGrades::students($m->learning_group_id, $week);
        $scores = StudentGrades::weekScores($tutor, $m->learning_group_id, $m->program_id, 'weekly', $week);
        $gw = ['week' => $week, 'students' => $students, 'scores' => $scores, 'locked' => StudentGrades::locked($tutor, $m->learning_group_id, $week),
            'scored' => $students->filter(fn ($s) => $scores->has($s->id) && ($scores[$s->id]->theory_score !== null || $scores[$s->id]->practical_score !== null))->count()];

        return view('tentor.laporan', ['m' => $m, 'f' => TutorReports::form($m, $tutor), 'as' => TutorAssessments::show($m, $tutor), 'gw' => $gw]);
    }
}
