<?php

namespace App\Http\Controllers\Web\Tentor;

use App\Domain\Replacement\SubstituteInbox;
use App\Domain\Tutor\CurrentTutor;
use App\Http\Controllers\Controller;
use App\Models\LeaveRejectionReason;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PermintaanPenggantiController extends Controller
{
    public function index(Request $request): View
    {
        $tutor = CurrentTutor::for($request->user());

        return view('tentor.permintaan-pengganti', [
            'items' => SubstituteInbox::list($tutor),
            'reasons' => LeaveRejectionReason::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }
}
