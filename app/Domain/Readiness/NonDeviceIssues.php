<?php

namespace App\Domain\Readiness;

use App\Domain\Audit\Audit;
use App\Enums\NonDeviceIssueCategory;
use App\Enums\NonDeviceIssueStatus;
use App\Exceptions\ApiException;
use App\Models\Meeting;
use App\Models\NonDeviceIssue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Kendala nonperangkat (AC-AD-10.4): dicatat dengan Pertemuan terdampak, lalu dipantau Terbuka → Ditangani → Selesai.
 * Status Selesai wajib disertai tindakan akhir dan mengunci kendala. Jadwal tidak berubah dari sini; penyesuaian lewat
 * AD-09 (AC-AD-10.5).
 */
class NonDeviceIssues
{
    /**
     * @param  array{school_id: int, category: string, description: string, party: string, action?: string|null, meeting_ids: list<int>}  $data
     */
    public static function create(array $data): NonDeviceIssue
    {
        $meetingIds = array_values(array_unique($data['meeting_ids']));

        $found = Meeting::query()->whereIn('id', $meetingIds)->where('school_id', $data['school_id'])->count();

        if ($found !== count($meetingIds)) {
            throw ApiException::validation('Ada Pertemuan yang bukan milik sekolah ini.', ['meeting_ids' => ['Pilih Pertemuan dari sekolah yang sama.']]);
        }

        return DB::transaction(function () use ($data, $meetingIds) {
            $issue = NonDeviceIssue::query()->create([
                'school_id' => $data['school_id'],
                'category' => NonDeviceIssueCategory::from($data['category']),
                'description' => trim($data['description']),
                'party' => trim($data['party']),
                'action' => filled($data['action'] ?? null) ? trim($data['action']) : null,
                'status' => NonDeviceIssueStatus::Open,
                'created_by' => auth()->id(),
            ]);
            $issue->meetings()->attach($meetingIds);
            $issue->updates()->create(['status' => NonDeviceIssueStatus::Open, 'note' => 'Kendala dicatat.', 'created_by' => auth()->id(), 'created_at' => now()]);

            Audit::record('non_device_issue.created', ['type' => 'non_device_issue', 'id' => $issue->id, 'label' => $issue->category->label()], null, [
                'school_id' => $issue->school_id, 'category' => $issue->category->label(), 'meetings' => count($meetingIds),
            ]);

            return $issue->load(['school:id,name', 'meetings.group:id,name', 'meetings.schedule:id,academic_year,semester', 'updates.author:id,name']);
        });
    }

    /**
     * Catat perkembangan: ubah status dan/atau tindakan. Selesai wajib `final_action`.
     */
    public static function update(NonDeviceIssue $issue, NonDeviceIssueStatus $status, ?string $note, ?string $action, ?string $finalAction): NonDeviceIssue
    {
        $note = filled($note) ? trim($note) : null;
        $finalAction = filled($finalAction) ? trim($finalAction) : null;

        if ($status === NonDeviceIssueStatus::Open) {
            throw ApiException::validation('Status tidak dapat dikembalikan ke Terbuka.', ['status' => ['Pilih Ditangani atau Selesai.']]);
        }

        if ($status === NonDeviceIssueStatus::Resolved && $finalAction === null) {
            throw ApiException::validation('Tindakan akhir wajib diisi untuk status Selesai.', ['final_action' => ['Tulis tindakan akhir yang dilakukan.']]);
        }

        return DB::transaction(function () use ($issue, $status, $note, $action, $finalAction) {
            $issue = NonDeviceIssue::query()->lockForUpdate()->findOrFail($issue->id);

            if ($issue->isResolved()) {
                throw ApiException::conflict('Kendala ini sudah Selesai.', [], 'ISSUE_RESOLVED');
            }

            $before = ['status' => $issue->status->label(), 'action' => $issue->action];
            $issue->forceFill([
                'status' => $status,
                'action' => filled($action) ? trim($action) : $issue->action,
                'final_action' => $status === NonDeviceIssueStatus::Resolved ? $finalAction : null,
                'resolved_at' => $status === NonDeviceIssueStatus::Resolved ? now() : null,
            ])->save();

            $issue->updates()->create([
                'status' => $status,
                'note' => $status === NonDeviceIssueStatus::Resolved ? trim("Tindakan akhir: {$finalAction}. ".$note) : $note,
                'created_by' => auth()->id(),
                'created_at' => now(),
            ]);

            Audit::record(
                'non_device_issue.updated', ['type' => 'non_device_issue', 'id' => $issue->id, 'label' => $issue->category->label()],
                $before, ['status' => $status->label(), 'action' => $issue->action], $note,
            );

            return $issue->load(['school:id,name', 'meetings.group:id,name', 'meetings.schedule:id,academic_year,semester', 'updates.author:id,name']);
        });
    }

    /**
     * @param  array{status?: string|null, school_id?: int|string|null}  $filters
     * @return Builder<NonDeviceIssue>
     */
    public static function query(array $filters): Builder
    {
        $status = NonDeviceIssueStatus::tryFrom((string) ($filters['status'] ?? ''));

        return NonDeviceIssue::query()
            ->when($status !== null, fn (Builder $q) => $q->where('status', $status), fn (Builder $q) => $q->when(($filters['status'] ?? null) !== 'all', fn (Builder $q2) => $q2->where('status', '!=', NonDeviceIssueStatus::Resolved)))
            ->when(filled($filters['school_id'] ?? null), fn (Builder $q) => $q->where('school_id', $filters['school_id']))
            ->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'in_progress' THEN 1 ELSE 2 END")
            ->orderByDesc('id');
    }
}
