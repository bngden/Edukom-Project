<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Payroll\PayrollPayments;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Api\V1\LeaveRecapController;
use App\Http\Controllers\Api\V1\PayrollPeriodController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PayrollBulkTransferRequest;
use App\Http\Requests\Api\V1\PayrollPaymentRequest;
use App\Http\Requests\Api\V1\PeriodRecapRequest;
use App\Models\PayrollPayment;
use App\Models\Tutor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pencatatan pembayaran honorarium (AD-27).
 */
class PembayaranController extends Controller
{
    public function index(PeriodRecapRequest $request): View
    {
        $month = $request->validated()['month'] ?? now()->format('Y-m');
        $p = PayrollPeriodController::period($month);

        return view('admin.pembayaran', ['period' => $p, 'month' => $month, 'rows' => PayrollPayments::summary($p), 'payments' => PayrollPayments::history($p)]);
    }

    public function store(PayrollPaymentRequest $request): RedirectResponse
    {
        $d = $request->validated();
        PayrollPayments::record(PayrollPeriodController::period($d['month']), Tutor::query()->findOrFail($d['tutor_id']), $d['paid_on'], isset($d['amount']) ? (int) $d['amount'] : null,
            PaymentMethod::from($d['method']), $request->file('proof'), $d['proof_note'] ?? null);

        return redirect()->route('admin.pembayaran', ['month' => $d['month']])->with('status', 'Pembayaran dicatat.');
    }

    public function bulk(PayrollBulkTransferRequest $request): RedirectResponse
    {
        $d = $request->validated();
        PayrollPayments::bulkTransfer(PayrollPeriodController::period($d['month']), $d['paid_on'], $d['items'], $d['proof_note'] ?? null);

        return redirect()->route('admin.pembayaran', ['month' => $d['month']])->with('status', 'Transfer massal dicatat.');
    }

    public function void(Request $request, PayrollPayment $payment): RedirectResponse
    {
        $d = $request->validate(['reason' => ['required', 'string', 'max:2000'], 'month' => ['required', 'date_format:Y-m']]);
        PayrollPayments::void($payment, $d['reason']);

        return redirect()->route('admin.pembayaran', ['month' => $d['month']])->with('status', 'Catatan pembayaran dibatalkan.');
    }

    public function plan(Request $request): RedirectResponse
    {
        $d = $request->validate(['month' => ['required', 'date_format:Y-m'], 'planned_pay_on' => ['required', 'date_format:Y-m-d']]);
        PayrollPayments::plan(PayrollPeriodController::period($d['month']), $d['planned_pay_on']);

        return redirect()->route('admin.pembayaran', ['month' => $d['month']])->with('status', 'Tanggal rencana pembayaran disimpan.');
    }

    public function export(PeriodRecapRequest $request): StreamedResponse
    {
        $month = $request->validated()['month'] ?? now()->format('Y-m');

        return LeaveRecapController::csv(PayrollPayments::export(PayrollPeriodController::period($month)), 'pembayaran-honorarium-'.$month);
    }
}
