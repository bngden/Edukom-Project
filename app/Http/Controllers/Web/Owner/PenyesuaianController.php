<?php

namespace App\Http\Controllers\Web\Owner;

use App\Domain\Payroll\PayrollObjections;
use App\Enums\ObjectionStatus;
use App\Http\Controllers\Controller;
use App\Models\PayrollObjection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Keputusan usulan penyesuaian honorarium dari sanggahan tentor (OW-08).
 */
class PenyesuaianController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'proposed');
        $decided = [ObjectionStatus::Settled->value, ObjectionStatus::OwnerRejected->value];
        $query = PayrollObjection::query()->with(['tutor:id,name', 'period', 'targetPeriod'])
            ->whereIn('status', $status === 'decided' ? $decided : [ObjectionStatus::Proposed->value]);

        return view('owner.penyesuaian.index', [
            'items' => $query->orderByDesc('id')->paginate(20)->withQueryString(),
            'status' => $status === 'decided' ? 'decided' : 'proposed',
            'pending' => PayrollObjection::query()->where('status', ObjectionStatus::Proposed->value)->count(),
        ]);
    }

    public function show(PayrollObjection $objection): View
    {
        abort_unless(in_array($objection->status, [ObjectionStatus::Proposed, ObjectionStatus::Settled, ObjectionStatus::OwnerRejected], true), 404);

        return view('owner.penyesuaian.show', ['o' => $objection->load(['tutor:id,name', 'period', 'targetPeriod', 'slip'])]);
    }

    public function decide(Request $request, PayrollObjection $objection): RedirectResponse
    {
        $d = $request->validate(['decision' => ['required', 'in:approve,reject'], 'note' => ['required', 'string', 'max:2000']], [], ['note' => 'alasan', 'decision' => 'keputusan']);
        PayrollObjections::ownerDecide($objection, $d['decision'] === 'approve', $d['note']);

        return to_route('owner.penyesuaian.show', $objection)->with('status', $d['decision'] === 'approve' ? 'Usulan penyesuaian disetujui dan dicatat pada periode berjalan.' : 'Usulan penyesuaian ditolak.');
    }
}
