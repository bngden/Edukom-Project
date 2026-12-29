<?php

namespace App\Http\Controllers\Web\Tentor;

use App\Domain\Attendance\AttendanceCheckIns;
use App\Domain\Tutor\CurrentTutor;
use App\Models\Meeting;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PresensiController extends Controller
{
    public function index(Request $request): View
    {
        $tutor = CurrentTutor::for($request->user());

        $sessions = AttendanceCheckIns::today($tutor);
        // Titik sekolah per pertemuan untuk peta tampilan (hanya baca).
        $sites = Meeting::query()->with('school:id,latitude,longitude,geofence_radius_m')->whereIn('id', array_column($sessions, 'meeting_id'))->get()
            ->mapWithKeys(fn (Meeting $m) => [$m->id => ['lat' => $m->school->latitude, 'lng' => $m->school->longitude, 'radius' => (int) $m->school->geofence_radius_m]])->all();

        return view('tentor.presensi', ['sessions' => $sessions, 'history' => AttendanceCheckIns::history($tutor, 30), 'sites' => $sites]);
    }
}
