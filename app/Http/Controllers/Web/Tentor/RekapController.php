<?php

namespace App\Http\Controllers\Web\Tentor;

use App\Domain\Tutor\CurrentTutor;
use App\Domain\Tutor\TutorRecap;
use App\Enums\Semester;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RekapController extends Controller
{
    public function index(Request $request): View
    {
        $now = now();
        $start = $now->month >= 7 ? $now->year : $now->year - 1;
        $d = $request->validate(['academic_year' => ['nullable', 'regex:/^\d{4}\/\d{4}$/'], 'semester' => ['nullable', 'in:odd,even'], 'month' => ['nullable', 'date_format:Y-m']]);
        $year = $d['academic_year'] ?? $start.'/'.($start + 1);
        $semester = Semester::from($d['semester'] ?? ($now->month >= 7 ? 'odd' : 'even'));

        return view('tentor.rekap', ['recap' => TutorRecap::for(CurrentTutor::for($request->user()), $year, $semester, $d['month'] ?? null)]);
    }
}
