<?php

namespace App\Domain\Payroll;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Enums\PaymentMethod;
use App\Enums\PayoutStatus;
use App\Enums\PayrollPeriodStatus;
use App\Exceptions\ApiException;
use App\Models\PayrollPayment;
use App\Models\PayrollPeriod;
use App\Models\PayrollSlip;
use App\Models\Tutor;
use App\Notifications\EdukomNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Pembayaran honorarium (AD-27). Nilai yang disetujui = total slip terbaru; pembayaran dapat dicicil dan dibatalkan dengan alasan.
 */
class PayrollPayments
{
    private static function assertApproved(PayrollPeriod $p): void
    {
        if (! in_array($p->status, [PayrollPeriodStatus::Approved, PayrollPeriodStatus::PartiallyApproved], true)) {
            throw ApiException::conflict('Pembayaran hanya dapat dicatat untuk honorarium yang sudah disetujui Owner.', [], 'PAYROLL_NOT_APPROVED');
        }
    }

    public static function approvedAmount(PayrollPeriod $p, int $tutorId): int
    {
        return (int) PayrollSlip::query()->where('payroll_period_id', $p->id)->where('tutor_id', $tutorId)->where('is_current', true)->value('total');
    }

    public static function paidAmount(PayrollPeriod $p, int $tutorId): int
    {
        return (int) PayrollPayment::query()->where('payroll_period_id', $p->id)->where('tutor_id', $tutorId)->whereNull('voided_at')->sum('amount');
    }

    public static function status(PayrollPeriod $p, int $approved, int $paid): PayoutStatus
    {
        if ($approved > 0 && $paid >= $approved) {
            return PayoutStatus::Paid;
        }
        if ($p->planned_pay_on !== null && today()->gt($p->planned_pay_on)) {
            return PayoutStatus::Delayed;
        }

        return $paid > 0 ? PayoutStatus::Partial : PayoutStatus::Unpaid;
    }

    public static function plan(PayrollPeriod $p, string $date): PayrollPeriod
    {
        self::assertApproved($p);
        $p->forceFill(['planned_pay_on' => $date])->save();
        Audit::record('payroll_payment.planned', $p, null, ['Rencana bayar' => $date]);

        return $p;
    }

    /**
     * Satu catatan pembayaran. Transfer wajib memakai rekening dari profil tentor; nominal tidak boleh melebihi sisa.
     */
    public static function record(PayrollPeriod $p, Tutor $tutor, string $paidOn, ?int $amount, PaymentMethod $method, ?UploadedFile $proof = null, ?string $note = null, ?string $batch = null): PayrollPayment
    {
        return DB::transaction(function () use ($p, $tutor, $paidOn, $amount, $method, $proof, $note, $batch) {
            $p = PayrollPeriod::query()->lockForUpdate()->findOrFail($p->id);
            self::assertApproved($p);
            $approved = self::approvedAmount($p, $tutor->id);
            if ($approved <= 0) {
                throw ApiException::conflict('Tentor tidak memiliki honorarium yang disetujui pada periode ini.', [], 'NO_APPROVED_AMOUNT');
            }
            $remaining = $approved - self::paidAmount($p, $tutor->id);
            $amount ??= $remaining;
            if ($amount <= 0) {
                throw ApiException::validation('Nominal tidak valid.', ['amount' => ['Nominal harus lebih dari nol.']]);
            }
            if ($amount > $remaining) {
                throw ApiException::conflict('Total pembayaran melebihi nilai yang disetujui (sisa Rp'.number_format($remaining, 0, ',', '.').').', [], 'PAYMENT_EXCEEDS_APPROVED');
            }
            if ($method === PaymentMethod::Transfer && (blank($tutor->bank_name) || blank($tutor->bank_account_number) || blank($tutor->bank_account_holder))) {
                throw ApiException::conflict("Rekening tujuan {$tutor->name} belum lengkap di profil tentor.", [], 'BANK_ACCOUNT_MISSING');
            }
            $pay = PayrollPayment::query()->create(['payroll_period_id' => $p->id, 'tutor_id' => $tutor->id, 'paid_on' => $paidOn, 'amount' => $amount, 'method' => $method,
                'bank_name' => $method === PaymentMethod::Transfer ? $tutor->bank_name : null, 'bank_account_number' => $method === PaymentMethod::Transfer ? $tutor->bank_account_number : null,
                'bank_account_holder' => $method === PaymentMethod::Transfer ? $tutor->bank_account_holder : null, 'proof_path' => $proof?->store('payment-proofs', 'local'), 'proof_note' => $note, 'batch_ref' => $batch, 'created_by' => auth()->id()]);
            Audit::record('payroll_payment.recorded', $pay, null, ['Tentor' => $tutor->name, 'Nominal' => $amount, 'Cara' => $method->label()]);
            if ($tutor->user) {
                Notifier::send($tutor->user, new EdukomNotification('payroll.paid', 'Honorarium dibayarkan', 'Pembayaran honorarium Rp'.number_format($amount, 0, ',', '.').' periode '.$p->starts_on->format('m/Y').' telah dicatat.', 'payroll_payment', $pay->id));
            }

            return $pay;
        });
    }

    /**
     * Transfer untuk banyak tentor sekaligus; semua berhasil atau tidak ada yang tercatat.
     *
     * @param  list<array{tutor_id: int, amount?: ?int}>  $items
     * @return list<PayrollPayment>
     */
    public static function bulkTransfer(PayrollPeriod $p, string $paidOn, array $items, ?string $note = null): array
    {
        if ($items === []) {
            throw ApiException::validation('Pilih minimal satu tentor.', ['items' => ['Pilih minimal satu tentor.']]);
        }
        $batch = 'TRF-'.now()->format('YmdHis').'-'.substr(bin2hex(random_bytes(3)), 0, 6);

        return DB::transaction(fn () => array_map(fn ($i) => self::record($p, Tutor::query()->findOrFail($i['tutor_id']), $paidOn, isset($i['amount']) ? (int) $i['amount'] : null, PaymentMethod::Transfer, null, $note, $batch), $items));
    }

    public static function void(PayrollPayment $pay, string $reason): PayrollPayment
    {
        if (blank($reason)) {
            throw ApiException::validation('Alasan pembatalan wajib diisi.', ['reason' => ['Tulis alasan pembatalan.']]);
        }

        return DB::transaction(function () use ($pay, $reason) {
            $pay = PayrollPayment::query()->lockForUpdate()->findOrFail($pay->id);
            if ($pay->voided_at !== null) {
                throw ApiException::conflict('Catatan pembayaran sudah dibatalkan.', [], 'PAYMENT_ALREADY_VOIDED');
            }
            $pay->forceFill(['voided_at' => now(), 'voided_by' => auth()->id(), 'void_reason' => trim($reason)])->save();
            Audit::record('payroll_payment.voided', $pay, ['Status' => 'Berlaku'], ['Status' => 'Dibatalkan'], trim($reason));

            return $pay;
        });
    }

    /**
     * Ringkasan per tentor pada periode: disetujui, dibayar, sisa, status.
     *
     * @return list<array<string, mixed>>
     */
    public static function summary(PayrollPeriod $p): array
    {
        $slips = PayrollSlip::query()->with('tutor')->where('payroll_period_id', $p->id)->where('is_current', true)->get();
        $paid = PayrollPayment::query()->where('payroll_period_id', $p->id)->whereNull('voided_at')->selectRaw('tutor_id, SUM(amount) s')->groupBy('tutor_id')->pluck('s', 'tutor_id');

        return $slips->map(function (PayrollSlip $s) use ($p, $paid) {
            $pd = (int) ($paid[$s->tutor_id] ?? 0);
            $st = self::status($p, (int) $s->total, $pd);

            return ['tutor_id' => $s->tutor_id, 'tutor' => $s->tutor->name, 'approved' => (int) $s->total, 'paid' => $pd, 'remaining' => max(0, (int) $s->total - $pd), 'status' => $st->value, 'status_label' => $st->label(),
                'bank' => $s->tutor->bank_name ? $s->tutor->bank_name.' '.$s->tutor->bank_account_number.' a.n. '.$s->tutor->bank_account_holder : null];
        })->sortBy('tutor')->values()->all();
    }

    /** @return list<PayrollPayment> */
    public static function history(PayrollPeriod $p, ?int $tutorId = null): array
    {
        return PayrollPayment::query()->with('tutor:id,name')->where('payroll_period_id', $p->id)->when($tutorId, fn ($q) => $q->where('tutor_id', $tutorId))->orderBy('paid_on')->orderBy('id')->get()->all();
    }

    /** @return list<list<string|int>> */
    public static function export(PayrollPeriod $p): array
    {
        $out = [['Tentor', 'Periode', 'Tanggal Bayar', 'Nominal', 'Cara', 'Bank', 'No. Rekening', 'Atas Nama', 'Referensi Batch', 'Catatan Bukti', 'Status', 'Alasan Pembatalan']];
        foreach (self::history($p) as $x) {
            $out[] = [$x->tutor->name, $p->starts_on->format('Y-m'), $x->paid_on->toDateString(), $x->amount, $x->method->label(), (string) $x->bank_name, (string) $x->bank_account_number, (string) $x->bank_account_holder,
                (string) $x->batch_ref, (string) $x->proof_note, $x->voided_at ? 'Dibatalkan' : 'Berlaku', (string) $x->void_reason];
        }

        return $out;
    }

    public static function resource(PayrollPayment $x): array
    {
        return ['id' => $x->id, 'tutor_id' => $x->tutor_id, 'tutor' => $x->tutor?->name, 'paid_on' => $x->paid_on->toDateString(), 'amount' => (int) $x->amount, 'method' => $x->method->value, 'method_label' => $x->method->label(),
            'bank' => $x->bank_account_number ? ['name' => $x->bank_name, 'number' => $x->bank_account_number, 'holder' => $x->bank_account_holder] : null, 'has_proof' => $x->proof_path !== null, 'proof_note' => $x->proof_note,
            'batch_ref' => $x->batch_ref, 'voided' => $x->voided_at !== null, 'void_reason' => $x->void_reason];
    }
}
