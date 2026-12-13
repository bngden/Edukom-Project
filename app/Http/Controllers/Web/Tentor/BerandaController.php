<?php

namespace App\Http\Controllers\Web\Tentor;

use App\Domain\Tutor\CurrentTutor;
use App\Domain\Tutor\TutorHome;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function __invoke(Request $request): View
    {
        $tutor = CurrentTutor::for($request->user());

        return view('tentor.beranda', ['tutor' => $tutor, 'home' => TutorHome::for($request->user(), $tutor, today())]);
    }
}
