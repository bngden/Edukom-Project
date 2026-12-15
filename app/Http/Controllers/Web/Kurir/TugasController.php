<?php

namespace App\Http\Controllers\Web\Kurir;

use App\Domain\Distribution\CourierTasks;
use App\Http\Controllers\Controller;
use App\Models\DistributionAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Daftar, rincian, dan riwayat tugas distribusi Kurir (KR-01, KR-06.2). Tidak ada aksi tolak tugas (AC-KR-01.4).
 */
class TugasController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = array_key_exists((string) $request->query('tab'), CourierTasks::TABS) ? $request->query('tab') : 'akan-datang';

        return view('kurir.tugas', [
            'tab' => $tab,
            'tabs' => CourierTasks::TABS,
            'counts' => CourierTasks::counts($user),
            'assignments' => CourierTasks::forTab($user, $tab)->paginate(15)->withQueryString(),
        ]);
    }

    public function show(Request $request, DistributionAssignment $distributionAssignment): View
    {
        Gate::authorize('view', $distributionAssignment);

        return view('kurir.tugas-detail', [
            'a' => CourierTasks::detail($distributionAssignment),
            'mapUrl' => CourierTasks::mapUrl($distributionAssignment),
            'admins' => CourierTasks::adminContacts(),
        ]);
    }

    public function riwayat(Request $request): View
    {
        return view('kurir.riwayat', ['assignments' => CourierTasks::history($request->user())->paginate(15)]);
    }
}
