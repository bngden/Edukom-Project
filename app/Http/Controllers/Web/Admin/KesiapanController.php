<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Readiness\NonDeviceIssues;
use App\Domain\Readiness\ReadinessCorrections;
use App\Domain\Readiness\ReadinessMonitor;
use App\Enums\NonDeviceIssueCategory;
use App\Enums\NonDeviceIssueStatus;
use App\Enums\ReadinessStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\Admin\CorrectReadinessFormRequest;
use App\Http\Requests\Web\Admin\StoreNonDeviceIssueFormRequest;
use App\Http\Requests\Web\Admin\UpdateNonDeviceIssueFormRequest;
use App\Models\Meeting;
use App\Models\NonDeviceIssue;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman Kesiapan Operasional (AD-10): status kesiapan perangkat per Pertemuan Terbit, koreksi Admin, dan kendala
 * nonperangkat. Aturan bisnis di App\Domain\Readiness.
 */
class KesiapanController extends Controller
{
    private const ISSUE_STATUSES = ['aktif' => null, 'terbuka' => 'open', 'ditangani' => 'in_progress', 'selesai' => 'resolved', 'semua' => 'all'];

    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'kendala' ? 'kendala' : 'kesiapan';
        $schoolId = $request->integer('sekolah') ?: null;
        $schools = School::query()->where('is_active', true)->orderBy('name')->limit(300)->get(['id', 'name']);
        $data = ['tab' => $tab, 'schools' => $schools, 'schoolId' => $schoolId, 'windowDays' => ReadinessMonitor::windowDays()];

        if ($tab === 'kesiapan') {
            $status = ReadinessStatus::tryFrom((string) $request->query('status'));
            $rows = ReadinessMonitor::rows([
                'school_id' => $schoolId, 'status' => $status?->value,
                'date_from' => $this->date($request->query('dari')), 'date_to' => $this->date($request->query('sampai')),
            ]);
            $rows = new \Illuminate\Pagination\LengthAwarePaginator(
                collect($rows)->forPage(\Illuminate\Pagination\Paginator::resolveCurrentPage(), 15)->values(), count($rows), 15,
                \Illuminate\Pagination\Paginator::resolveCurrentPage(), ['path' => $request->url(), 'query' => $request->query()],
            );

            return view('admin.kesiapan-operasional', [
                ...$data, 'rows' => $rows, 'status' => $status, 'statuses' => ReadinessStatus::cases(), 'correctable' => ReadinessStatus::correctable(),
                'dateFrom' => $this->date($request->query('dari')), 'dateTo' => $this->date($request->query('sampai')),
            ]);
        }

        $issueTab = array_key_exists((string) $request->query('status'), self::ISSUE_STATUSES) ? (string) $request->query('status') : 'aktif';
        $issues = NonDeviceIssues::query(['status' => self::ISSUE_STATUSES[$issueTab], 'school_id' => $schoolId])
            ->with(['school:id,name', 'meetings.group:id,name', 'meetings.schedule:id,academic_year,semester', 'updates.author:id,name'])
            ->paginate(15)->withQueryString();

        return view('admin.kesiapan-operasional', [
            ...$data, 'issues' => $issues, 'issueTab' => $issueTab, 'issueTabs' => ['aktif' => 'Belum selesai', 'selesai' => 'Selesai', 'semua' => 'Semua'],
            'categories' => NonDeviceIssueCategory::cases(), 'progressStatuses' => [NonDeviceIssueStatus::InProgress, NonDeviceIssueStatus::Resolved],
            'meetingChoices' => $schoolId === null ? collect() : Meeting::query()->where('school_id', $schoolId)
                ->whereIn('status', ['published', 'cancelled'])->whereDate('date', '>=', today()->subDays(14))
                ->with('group:id,name')->orderBy('date')->orderBy('starts_at')->limit(200)->get(),
        ]);
    }

    public function correct(CorrectReadinessFormRequest $request, Meeting $meeting): RedirectResponse
    {
        try {
            ReadinessCorrections::record($meeting, ReadinessStatus::from($request->validated('status')), $request->validated('reason'));
        } catch (ApiException $e) {
            return back()->withErrors(['general' => $e->getMessage()], 'correct')->withInput(['meeting_id' => $meeting->id]);
        }

        return back()->with('status', 'Koreksi dicatat. Status otomatis tetap tersimpan dan tampil berdampingan.');
    }

    public function storeIssue(StoreNonDeviceIssueFormRequest $request): RedirectResponse
    {
        try {
            NonDeviceIssues::create($request->validated());
        } catch (ApiException $e) {
            return back()->withErrors($e->errors !== [] ? $e->errors : ['general' => $e->getMessage()], 'issue')->withInput();
        }

        return redirect()->route('admin.kesiapan-operasional', ['tab' => 'kendala', 'sekolah' => $request->validated('school_id')])
            ->with('status', 'Kendala dicatat dengan status Terbuka.');
    }

    public function updateIssue(UpdateNonDeviceIssueFormRequest $request, NonDeviceIssue $issue): RedirectResponse
    {
        $v = $request->validated();

        try {
            NonDeviceIssues::update($issue, NonDeviceIssueStatus::from($v['status']), $v['note'] ?? null, $v['action'] ?? null, $v['final_action'] ?? null);
        } catch (ApiException $e) {
            return back()->withErrors(['general' => $e->getMessage()], 'progress')->withInput(['issue_id' => $issue->id] + $request->all());
        }

        return back()->with('status', 'Perkembangan kendala dicatat.');
    }

    private function date(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : null;
    }
}
