<?php

namespace App\Http\Controllers\Web\Owner;

use App\Domain\Payroll\PayrollCalculation;
use App\Domain\Payroll\PayrollSubmission;
use App\Enums\PayrollPeriodStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\PayrollApproval;
use App\Models\PayrollPayment;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Models\Tutor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Persetujuan honorarium periode (OW-07). Owner tidak mengubah nilai; hanya menyetujui atau menolak.
 */
class HonorariumController extends Controller
{
    public function index(): View
    {
        $periods = PayrollPeriod::query()
            ->whereIn('status', [PayrollPeriodStatus::AwaitingApproval->value, PayrollPeriodStatus::PartiallyApproved->value, PayrollPeriodStatus::Approved->value, PayrollPeriodStatus::Rejected->value])
            ->whereHas('runs')->orderByDesc('starts_on')->get();

        $rows = $periods->map(function (PayrollPeriod $p) {
            $s = PayrollCalculation::summary($p);

            return ['period' => $p, 'tutors' => $s['rows']->count(), 'total' => (int) $s['rows']->sum('total'), 'warnings' => $s['rows']->filter(fn ($r) => $r['warnings'] !== [])->count()];
        });

        return view('owner.honorarium.index', ['rows' => $rows, 'pending' => $periods->where('status', PayrollPeriodStatus::AwaitingApproval)->count()]);
    }

    public function show(string $month): View
    {
        $period = $this->period($month);
        $run = PayrollRun::query()->where('payroll_period_id', $period->id)->with('decider:id,name')->firstOrFail();

        return view('owner.honorarium.show', ['period' => $period, 'month' => $month, 'run' => $run, 'summary' => PayrollCalculation::summary($period),
            'approved' => PayrollApproval::query()->where('payroll_period_id', $period->id)->pluck('tutor_id')->all(),
            'paid' => PayrollPayment::query()->where('payroll_period_id', $period->id)->whereNull('voided_at')->pluck('tutor_id')->unique()->all()]);
    }

    public function tutor(string $month, Tutor $tutor): View
    {
        $period = $this->period($month);
        $detail = PayrollCalculation::detail($period, $tutor);
        abort_if($detail['lines']->isEmpty() && $detail['adjustments']->isEmpty(), 404);
        $attendance = Attendance::query()->where('tutor_id', $tutor->id)->whereIn('meeting_id', $detail['lines']->pluck('meeting_id')->filter()->unique())->get()->keyBy('meeting_id');

        return view('owner.honorarium.tutor', ['period' => $period, 'month' => $month, 'tutor' => $tutor, 'detail' => $detail, 'attendance' => $attendance]);
    }

    public function approve(string $month): RedirectResponse
    {
        PayrollSubmission::decide($this->period($month), 'approved');

        return to_route('owner.honorarium.show', $month)->with('status', 'Honorarium disetujui; slip diterbitkan kepada tentor.');
    }

    public function approveTutors(Request $request, string $month): RedirectResponse
    {
        $d = $request->validate(['tutor_ids' => ['required', 'array', 'min:1'], 'tutor_ids.*' => ['integer']], ['tutor_ids.required' => 'Pilih minimal satu tentor.'], ['tutor_ids' => 'tentor']);
        PayrollSubmission::approveTutors($this->period($month), $d['tutor_ids']);

        return to_route('owner.honorarium.show', $month)->with('status', 'Honorarium tentor terpilih disetujui; slip diterbitkan. Tentor lain tetap menunggu keputusan.');
    }

    public function revoke(Request $request, string $month, Tutor $tutor): RedirectResponse
    {
        $d = $request->validate(['reason' => ['required', 'string', 'max:2000']], [], ['reason' => 'alasan pembatalan']);
        PayrollSubmission::revokeTutor($this->period($month), $tutor, $d['reason']);

        return to_route('owner.honorarium.show', $month)->with('status', "Persetujuan honorarium {$tutor->name} dibatalkan dan slipnya ditarik.");
    }

    public function reject(Request $request, string $month): RedirectResponse
    {
        $d = $request->validate(['reason' => ['required', 'string', 'max:2000']], [], ['reason' => 'alasan penolakan']);
        PayrollSubmission::decide($this->period($month), 'rejected', $d['reason']);

        return to_route('owner.honorarium.show', $month)->with('status', 'Honorarium ditolak dan dikembalikan kepada Admin.');
    }

    private function period(string $month): PayrollPeriod
    {
        abort_unless(preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1, 404);

        return PayrollPeriod::query()->where('starts_on', $month.'-01')->firstOrFail();
    }
}
