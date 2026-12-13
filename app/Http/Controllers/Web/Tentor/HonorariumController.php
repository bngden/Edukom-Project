<?php

namespace App\Http\Controllers\Web\Tentor;

use App\Domain\Payroll\TutorPayslips;
use App\Domain\Tutor\CurrentTutor;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HonorariumController extends Controller
{
    public function index(Request $request): View
    {
        return view('tentor.honorarium', ['slips' => TutorPayslips::list(CurrentTutor::for($request->user()))]);
    }

    public function show(Request $request, string $slip): View
    {
        $s = TutorPayslips::own(CurrentTutor::for($request->user()), $slip);
        TutorPayslips::open($s);

        return view('tentor.honorarium-slip', ['slip' => TutorPayslips::detail($s->refresh()->load('period'))]);
    }
}
