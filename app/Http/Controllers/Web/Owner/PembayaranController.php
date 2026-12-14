<?php

namespace App\Http\Controllers\Web\Owner;

use App\Domain\Payroll\PayrollPayments;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PeriodRecapRequest;
use App\Models\PayrollPeriod;
use Illuminate\View\View;

/**
 * Pemantauan pembayaran honorarium, hanya baca (OW-13).
 */
class PembayaranController extends Controller
{
    public function index(PeriodRecapRequest $request): View
    {
        $month = $request->validated()['month'] ?? now()->format('Y-m');
        $period = PayrollPeriod::query()->where('starts_on', $month.'-01')->first();
        $rows = $period ? PayrollPayments::summary($period) : [];

        return view('owner.pembayaran.index', [
            'month' => $month, 'period' => $period, 'rows' => $rows, 'payments' => $period ? PayrollPayments::history($period) : [],
            'totals' => ['approved' => array_sum(array_column($rows, 'approved')), 'paid' => array_sum(array_column($rows, 'paid')), 'remaining' => array_sum(array_column($rows, 'remaining'))],
        ]);
    }
}
