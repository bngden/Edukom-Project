<?php

namespace App\Domain\Payroll;

use App\Domain\Audit\Audit;
use App\Domain\Policy\PolicyParameters;
use App\Enums\ObjectionStatus;
use App\Exceptions\ApiException;
use App\Models\PayrollObjection;
use App\Models\PayrollPayment;
use App\Models\PayrollSlip;
use App\Models\Tutor;

/**
 * Slip dan status pembayaran honorarium dari sisi Tentor (TN-17). Hanya slip miliknya; slip tentor lain dijawab 404.
 * Konfirmasi penerimaan bersifat opsional dan tidak mengubah status pembayaran (AC-TN-17.4).
 */
class TutorPayslips
{
    /** @return list<array<string, mixed>> */
    public static function list(Tutor $tutor): array
    {
        return PayrollSlip::query()->with('period')->where('tutor_id', $tutor->id)->where('is_current', true)
            ->orderByDesc('payroll_period_id')->get()->map(fn ($s) => self::resource($s))->all();
    }

    public static function own(Tutor $tutor, string $id): PayrollSlip
    {
        return PayrollSlip::query()->with('period')->where('tutor_id', $tutor->id)->whereKey($id)->firstOrFail();
    }

    /** Tandai slip sudah dibuka tentor (dibaca Admin pada AD-25). */
    public static function open(PayrollSlip $slip): void
    {
        if ($slip->opened_at === null) {
            $slip->forceFill(['opened_at' => now()])->save();
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(PayrollSlip $slip): array
    {
        $versions = PayrollSlip::query()->where('payroll_period_id', $slip->payroll_period_id)->where('tutor_id', $slip->tutor_id)->orderByDesc('version')->get()
            ->map(fn ($v) => ['id' => $v->id, 'version' => $v->version, 'is_current' => $v->is_current, 'is_revision' => $v->is_revision, 'revision_reason' => $v->revision_reason, 'total' => (int) $v->total, 'issued_at' => $v->issued_at->toIso8601String()])->all();

        $days = (int) (app(PolicyParameters::class)->getOrNull('objection_deadline_days') ?? 14);
        $deadline = $slip->issued_at->addDays($days);
        $objections = PayrollObjection::query()->with(['period', 'tutor'])->where('tutor_id', $slip->tutor_id)->where('payroll_period_id', $slip->payroll_period_id)->orderByDesc('id')->get();
        $busy = $objections->contains(fn ($o) => in_array($o->status, [...ObjectionStatus::open(), ObjectionStatus::Proposed], true));

        return self::resource($slip) + ['content' => $slip->content, 'versions' => $versions,
            'objection_deadline' => $deadline->toIso8601String(), 'can_object' => $slip->is_current && now()->lte($deadline) && ! $busy,
            'objections' => $objections->map(fn ($o) => self::objection($o))->all()];
    }

    /** @return array<string, mixed> */
    public static function resource(PayrollSlip $s): array
    {
        $p = $s->period;
        $paid = PayrollPayments::paidAmount($p, $s->tutor_id);
        $approved = PayrollPayments::approvedAmount($p, $s->tutor_id);
        $st = PayrollPayments::status($p, $approved, $paid);
        $payments = PayrollPayment::query()->where('payroll_period_id', $p->id)->where('tutor_id', $s->tutor_id)->whereNull('voided_at')->orderBy('paid_on')->orderBy('id')->get()
            ->map(fn ($x) => ['paid_on' => $x->paid_on->toDateString(), 'amount' => (int) $x->amount, 'method_label' => $x->method->label()])->all();

        return ['id' => $s->id, 'period' => $p->starts_on->format('Y-m'), 'version' => $s->version, 'is_current' => $s->is_current, 'is_revision' => $s->is_revision, 'revision_reason' => $s->revision_reason,
            'total' => (int) $s->total, 'issued_at' => $s->issued_at->toIso8601String(), 'opened' => $s->opened_at !== null,
            'payment' => ['status' => $st->value, 'status_label' => $st->label(), 'approved' => $approved, 'paid' => $paid, 'remaining' => max(0, $approved - $paid), 'planned_pay_on' => $p->planned_pay_on?->toDateString(), 'items' => $payments],
            'receipt_confirmed_at' => $s->receipt_confirmed_at?->toIso8601String()];
    }

    public static function ownObjection(Tutor $tutor, string $id): PayrollObjection
    {
        return PayrollObjection::query()->with(['period', 'tutor'])->where('tutor_id', $tutor->id)->whereKey($id)->firstOrFail();
    }

    /** @return array<string, mixed> */
    public static function objection(PayrollObjection $o): array
    {
        return ['id' => $o->id, 'slip_id' => $o->payroll_slip_id, 'period' => $o->period->starts_on->format('Y-m'), 'subject' => $o->subject->value, 'subject_label' => $o->subject->label(),
            'reason' => $o->reason, 'evidence_note' => $o->evidence_note, 'status' => $o->status->value, 'status_label' => $o->status->label(),
            'needs_info' => $o->status === ObjectionStatus::InfoRequested, 'can_withdraw' => in_array($o->status, [...ObjectionStatus::open(), ObjectionStatus::Proposed], true),
            'admin_note' => $o->decision_note, 'extra_info' => $o->extra_info, 'owner_note' => $o->owner_note,
            'proposed_amount' => $o->status === ObjectionStatus::Settled ? ($o->proposed_amount === null ? null : (int) $o->proposed_amount) : null,
            'submitted_at' => $o->created_at?->toIso8601String()];
    }

    public static function confirmReceipt(PayrollSlip $slip): PayrollSlip
    {
        if (! $slip->is_current) {
            throw ApiException::conflict('Hanya slip terbaru yang dapat dikonfirmasi.', [], 'NOT_CURRENT_SLIP');
        }
        if ($slip->receipt_confirmed_at !== null) {
            return $slip;
        }
        if (PayrollPayments::paidAmount($slip->period, $slip->tutor_id) <= 0) {
            throw ApiException::conflict('Belum ada pembayaran yang tercatat untuk dikonfirmasi.', [], 'NOTHING_PAID');
        }
        $slip->forceFill(['receipt_confirmed_at' => now()])->save();
        Audit::record('payroll_slip.receipt_confirmed', $slip, null, ['Periode' => $slip->period->starts_on->format('m/Y'), 'Versi' => $slip->version]);

        return $slip;
    }
}
