<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Payroll\PayrollObjections;
use App\Enums\ObjectionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RespondObjectionRequest;
use App\Models\PayrollObjection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Penanganan sanggahan honorarium (AD-26).
 */
class SanggahanController extends Controller
{
    public function index(Request $request): View
    {
        $d = $request->validate(['status' => ['nullable', 'in:open,pending,info_requested,rejected,proposed,settled,owner_rejected,all']]);
        $status = $d['status'] ?? 'open';
        $q = PayrollObjections::query($status === 'open' || $status === 'all' ? [] : ['status' => $status]);
        if ($status === 'open') {
            $q->whereIn('status', ObjectionStatus::open());
        }

        return view('admin.sanggahan', ['items' => $q->paginate(20)->withQueryString(), 'status' => $status, 'statuses' => ObjectionStatus::cases()]);
    }

    public function show(PayrollObjection $objection): View
    {
        return view('admin.sanggahan-detail', ['o' => $objection->load(['tutor:id,name', 'period', 'slip', 'targetPeriod']), 'overdue' => PayrollObjections::isOverdue($objection)]);
    }

    public function respond(RespondObjectionRequest $request, PayrollObjection $objection): RedirectResponse
    {
        $d = $request->validated();
        PayrollObjections::respond($objection, $d['decision'], $d['note'], isset($d['amount']) ? (int) $d['amount'] : null);

        return redirect()->route('admin.sanggahan.show', $objection)->with('status', 'Tanggapan disimpan.');
    }
}
