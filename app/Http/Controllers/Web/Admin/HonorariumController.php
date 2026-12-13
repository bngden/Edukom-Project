<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Payroll\PayrollCalculation;
use App\Http\Controllers\Api\V1\PayrollPeriodController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PayrollActionRequest;
use App\Http\Requests\Api\V1\PeriodRecapRequest;
use App\Models\School;
use App\Models\Tutor;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Perhitungan honorarium (AD-24).
 */
class HonorariumController extends Controller
{
    public function index(PeriodRecapRequest $request): View
    {
        $month = $request->validated()['month'] ?? now()->format('Y-m');
        $p = PayrollPeriodController::period($month);

        return view('admin.honorarium', ['period' => $p, 'month' => $month, 'summary' => PayrollCalculation::summary($p)]);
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
}
