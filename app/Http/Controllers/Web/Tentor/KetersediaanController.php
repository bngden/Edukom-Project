<?php

namespace App\Http\Controllers\Web\Tentor;

use App\Domain\Tutor\CurrentTutor;
use App\Domain\Tutor\TutorAvailabilities;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TentorAvailabilityRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KetersediaanController extends Controller
{
    public function index(Request $request): View
    {
        $tutor = CurrentTutor::for($request->user());

        return view('tentor.ketersediaan', ['active' => TutorAvailabilities::active($tutor), 'history' => TutorAvailabilities::history($tutor)->whereNotNull('superseded_at')->take(20)]);
    }

    public function store(TentorAvailabilityRequest $request): RedirectResponse
    {
        TutorAvailabilities::confirm(CurrentTutor::for($request->user()), $request->user(), $request->validated('items'));

        return redirect()->route('tentor.ketersediaan')->with('status', 'Ketersediaan dikonfirmasi. Jadwal yang sudah terbit tidak berubah.');
    }
}
