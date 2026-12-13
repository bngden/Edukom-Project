<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Payroll\PeriodRecap;
use App\Enums\AttendanceStatus;
use App\Http\Controllers\Api\V1\LeaveRecapController;
use App\Http\Controllers\Api\V1\PayrollPeriodController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PeriodActionRequest;
use App\Http\Requests\Api\V1\PeriodRecapRequest;
use App\Models\School;
use App\Models\Tutor;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rekap presensi dan penutupan periode (AD-23).
 */
class PeriodeRekapController extends Controller
{
    public function index(PeriodRecapRequest $request): View
    {
        $d = $request->validated();
        $month = $d['month'] ?? now()->format('Y-m');
        $p = PayrollPeriodController::period($month);

        return view('admin.periode-rekap', ['rows' => PeriodRecap::rows($p, $d), 'period' => $p, 'blockers' => PeriodRecap::blockers($p), 'month' => $month,
            'filters' => $d + ['tutor_id' => null, 'school_id' => null, 'status' => null], 'tutors' => Tutor::query()->orderBy('name')->get(['id', 'name']),
            'schools' => School::query()->orderBy('name')->get(['id', 'name']), 'statuses' => AttendanceStatus::cases()]);
    }

    public function export(PeriodRecapRequest $request): StreamedResponse
    {
        $d = $request->validated();

        return LeaveRecapController::csv(PeriodRecap::export(PayrollPeriodController::period($d['month'] ?? now()->format('Y-m')), $d, (string) $request->user()->name), 'rekap-presensi');
    }

    public function close(PeriodActionRequest $request): RedirectResponse
    {
        $d = $request->validated();
        PeriodRecap::close(PayrollPeriodController::period($d['month']), $d['note'] ?? null);

        return redirect()->route('admin.periode-rekap', ['month' => $d['month']])->with('status', 'Periode ditutup. Data presensi periode ini terkunci.');
    }

    public function reopen(PeriodActionRequest $request): RedirectResponse
    {
        $d = $request->validated();
        PeriodRecap::reopen(PayrollPeriodController::period($d['month']), (string) ($d['reason'] ?? ''));

        return redirect()->route('admin.periode-rekap', ['month' => $d['month']])->with('status', 'Periode dibuka kembali.');
    }
}
