<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Payroll\PayrollCalculation;
use App\Domain\Payroll\PayrollSlips;
use App\Domain\Payroll\PayrollSubmission;
use App\Http\Controllers\Api\V1\PayrollController;
use App\Http\Controllers\Api\V1\PayrollPeriodController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PayrollActionRequest;
use App\Http\Requests\Api\V1\PeriodRecapRequest;
use App\Models\PayrollRun;
use App\Models\PayrollSlip;
use App\Models\School;
use App\Models\Tutor;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Perhitungan honorarium (AD-24).
 */
class HonorariumController extends Controller
{
    public function index(PeriodRecapRequest $request): View
    {
        $month = $request->validated()['month'] ?? now()->format('Y-m');
        $p = PayrollPeriodController::period($month);

        return view('admin.honorarium', ['period' => $p, 'month' => $month, 'summary' => PayrollCalculation::summary($p), 'rejection' => PayrollRun::query()->where('payroll_period_id', $p->id)->value('rejection_reason')]);
    }

    public function show(PayrollActionRequest $request, Tutor $tutor): View
    {
        $p = PayrollPeriodController::period($request->validated()['month']);

        return view('admin.honorarium-detail', ['period' => $p, 'month' => $request->validated()['month'], 'detail' => PayrollCalculation::detail($p, $tutor),
            'schools' => School::query()->orderBy('name')->get(['id', 'name']), 'tutor' => $tutor]);
    }

    public function calculate(PayrollActionRequest $request): RedirectResponse
    {
        $month = $request->validated()['month'];
        PayrollCalculation::calculate(PayrollPeriodController::period($month));

        return redirect()->route('admin.honorarium', ['month' => $month])->with('status', 'Honorarium dihitung.');
    }

    public function fillDistance(PayrollActionRequest $request): RedirectResponse
    {
        $d = $request->validated();
        PayrollCalculation::fillDistance(PayrollPeriodController::period($d['month']), Tutor::query()->findOrFail($d['tutor_id']), School::query()->findOrFail($d['school_id']), (float) $d['km'], (string) ($d['reason'] ?? ''));

        return redirect()->route('admin.honorarium.show', ['tutor' => $d['tutor_id'], 'month' => $d['month']])->with('status', 'Jarak disimpan dan honorarium dihitung ulang.');
    }

    public function adjust(PayrollActionRequest $request): RedirectResponse
    {
        $d = $request->validated();
        PayrollCalculation::adjust(PayrollPeriodController::period($d['month']), Tutor::query()->findOrFail($d['tutor_id']), (int) $d['amount'], (string) ($d['reason'] ?? ''));

        return redirect()->route('admin.honorarium.show', ['tutor' => $d['tutor_id'], 'month' => $d['month']])->with('status', 'Penyesuaian disimpan.');
    }

    public function submit(PayrollActionRequest $request): RedirectResponse
    {
        $month = $request->validated()['month'];
        PayrollSubmission::submit(PayrollPeriodController::period($month));

        return redirect()->route('admin.honorarium', ['month' => $month])->with('status', 'Honorarium diajukan kepada Owner.');
    }

    public function withdraw(PayrollActionRequest $request): RedirectResponse
    {
        $month = $request->validated()['month'];
        PayrollSubmission::withdraw(PayrollPeriodController::period($month));

        return redirect()->route('admin.honorarium', ['month' => $month])->with('status', 'Pengajuan ditarik.');
    }

    public function slips(PeriodRecapRequest $request): View
    {
        $month = $request->validated()['month'] ?? now()->format('Y-m');
        $p = PayrollPeriodController::period($month);

        return view('admin.honorarium-slip', ['period' => $p, 'month' => $month, 'slips' => PayrollSlips::current($p)->map(fn (PayrollSlip $s) => PayrollController::slip($s))]);
    }

    public function slipDownload(PayrollSlip $slip): StreamedResponse
    {
        return PayrollController::slipDownloadFor($slip);
    }
}
