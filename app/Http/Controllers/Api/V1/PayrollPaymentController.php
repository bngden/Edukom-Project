<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Payroll\PayrollPayments;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PayrollBulkTransferRequest;
use App\Http\Requests\Api\V1\PayrollPaymentRequest;
use App\Http\Requests\Api\V1\PeriodRecapRequest;
use App\Models\PayrollPayment;
use App\Models\Tutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @group Admin — Pembayaran Honorarium
 */
class PayrollPaymentController extends Controller
{
    /**
     * Status pembayaran periode
     *
     * Per tentor: disetujui, dibayar, sisa, status (Belum Dibayar, Dibayar Sebagian, Dibayar, Tertunda), rekening dari profil tentor, dan riwayat catatan.
     */
    public function index(PeriodRecapRequest $request): JsonResponse
    {
        $p = PayrollPeriodController::period($request->validated()['month'] ?? now()->format('Y-m'));

        return response()->json(['data' => PayrollPayments::summary($p), 'meta' => ['period' => PayrollPeriodController::resource($p), 'planned_pay_on' => $p->planned_pay_on?->toDateString()],
            'payments' => array_map(PayrollPayments::resource(...), PayrollPayments::history($p))]);
    }

    /**
     * Catat pembayaran
     *
     * Hanya honorarium yang disetujui; `amount` kosong = melunasi sisa; transfer memakai rekening profil tentor; `proof` berkas opsional (jpg, png, pdf, maks 2 MB).
     */
    public function store(PayrollPaymentRequest $request): JsonResponse
    {
        $d = $request->validated();
        $pay = PayrollPayments::record(PayrollPeriodController::period($d['month']), Tutor::query()->findOrFail($d['tutor_id']), $d['paid_on'], isset($d['amount']) ? (int) $d['amount'] : null,
            PaymentMethod::from($d['method']), $request->file('proof'), $d['proof_note'] ?? null);

        return response()->json(['data' => PayrollPayments::resource($pay->load('tutor:id,name'))], 201);
    }

    /**
     * Transfer banyak tentor sekaligus
     *
     * `items[]` berisi `tutor_id` dan `amount` opsional (kosong = sisa). Semua berhasil atau tidak ada yang tercatat.
     */
    public function bulk(PayrollBulkTransferRequest $request): JsonResponse
    {
        $d = $request->validated();
        $rows = PayrollPayments::bulkTransfer(PayrollPeriodController::period($d['month']), $d['paid_on'], $d['items'], $d['proof_note'] ?? null);

        return response()->json(['data' => array_map(fn ($x) => PayrollPayments::resource($x->load('tutor:id,name')), $rows)], 201);
    }

    /**
     * Batalkan catatan pembayaran
     *
     * `reason` wajib. Catatan tidak dihapus.
     */
    public function void(Request $request, PayrollPayment $payment): JsonResponse
    {
        $d = $request->validate(['reason' => ['required', 'string', 'max:2000']]);

        return response()->json(['data' => PayrollPayments::resource(PayrollPayments::void($payment, $d['reason'])->load('tutor:id,name'))]);
    }

    /**
     * Tetapkan tanggal rencana pembayaran
     *
     * Honorarium yang melewati tanggal ini dan belum lunas berstatus Tertunda.
     */
    public function plan(Request $request): JsonResponse
    {
        $d = $request->validate(['month' => ['required', 'date_format:Y-m'], 'planned_pay_on' => ['required', 'date_format:Y-m-d']]);
        $p = PayrollPayments::plan(PayrollPeriodController::period($d['month']), $d['planned_pay_on']);

        return response()->json(['data' => ['planned_pay_on' => $p->planned_pay_on->toDateString()]]);
    }

    /**
     * Ekspor pembayaran (CSV)
     */
    public function export(PeriodRecapRequest $request): StreamedResponse
    {
        $month = $request->validated()['month'] ?? now()->format('Y-m');

        return LeaveRecapController::csv(PayrollPayments::export(PayrollPeriodController::period($month)), 'pembayaran-honorarium-'.$month);
    }
}
