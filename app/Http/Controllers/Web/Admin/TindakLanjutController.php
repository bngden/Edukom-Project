<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\FollowUp\FollowUps;
use App\Enums\FollowUpType;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\Admin\ResolveFollowUpFormRequest;
use App\Models\FollowUp;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman Daftar Tindak Lanjut (AD-15): penanda dari modul lain, disaring dan ditandai selesai dengan catatan.
 */
class TindakLanjutController extends Controller
{
    private const STATUSES = ['terbuka' => 'open', 'selesai' => 'resolved', 'semua' => 'all'];

    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), self::STATUSES) ? (string) $request->query('status') : 'terbuka';
        $dateFrom = $this->date($request->query('dari'));
        $dateTo = $this->date($request->query('sampai'));
        $filters = [
            'status' => self::STATUSES[$status],
            'type' => FollowUpType::tryFrom((string) $request->query('jenis'))?->value,
            'school_id' => $request->integer('sekolah') ?: null,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];

        $items = FollowUps::query($filters)
            ->with(['school:id,name', 'schedule:id,academic_year,semester', 'meeting:id,date,starts_at,ends_at', 'group:id,name', 'resolver:id,name'])
            ->paginate(25)
            ->withQueryString();

        return view('admin.tindak-lanjut', [
            'items' => $items,
            'status' => $status,
            'filters' => $filters,
            'types' => FollowUpType::cases(),
            'schools' => School::query()->where('is_active', true)->orderBy('name')->limit(300)->get(['id', 'name']),
            'urgentDays' => FollowUps::urgentDays(),
            'openCount' => FollowUp::query()->where('status', 'open')->count(),
        ]);
    }

    public function resolve(ResolveFollowUpFormRequest $request, FollowUp $followUp): RedirectResponse
    {
        try {
            FollowUps::resolve($followUp, $request->validated('note'));
        } catch (ApiException $e) {
            return back()->withErrors(['general' => $e->getMessage()], 'resolve')->withInput();
        }

        return back()->with('status', 'Butir ditandai selesai. Riwayatnya tetap tersimpan.');
    }

    private function date(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : null;
    }
}
