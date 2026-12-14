<?php

namespace App\Http\Controllers\Web\Owner;

use App\Domain\Replacement\LeaveRecap;
use App\Enums\ReplacementStatus;
use App\Http\Controllers\Api\V1\LeaveRecapController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LeaveRecapRequest;
use App\Models\Tutor;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rekap izin dan penggantian seluruh tentor, hanya baca (OW-12). Memakai LeaveRecap yang sama dengan AD-19.
 */
class IzinController extends Controller
{
    public function index(LeaveRecapRequest $request): View
    {
        $filters = $request->validated();

        return view('owner.izin.index', [
            'rows' => LeaveRecap::rows($filters),
            'filters' => $filters + ['from' => null, 'to' => null, 'tutor_id' => null, 'status' => null],
            'tutors' => Tutor::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => ReplacementStatus::cases(),
            'threshold' => LeaveRecap::threshold(),
            'fetched_at' => now(),
        ]);
    }

    public function export(LeaveRecapRequest $request): StreamedResponse
    {
        return LeaveRecapController::csv(LeaveRecap::export($request->validated(), (string) $request->user()->name));
    }
}
