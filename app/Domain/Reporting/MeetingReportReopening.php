<?php

namespace App\Domain\Reporting;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Domain\Notification\Recipients;
use App\Enums\ReportStatus;
use App\Exceptions\ApiException;
use App\Models\MeetingReport;
use App\Notifications\EdukomNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pembukaan kembali laporan Pertemuan terverifikasi oleh Owner (OW-06). Versi terverifikasi tetap tersimpan;
 * pembukaan membuat versi baru berstatus Perlu Perbaikan yang dapat diperbaiki tentor.
 */
class MeetingReportReopening
{
    /**
     * Versi terbaru per tentor per Pertemuan.
     *
     * @param  array{status?: ?string, school_id?: ?int, tutor_id?: ?int}  $filters
     * @return Builder<MeetingReport>
     */
    public static function query(array $filters = []): Builder
    {
        $status = $filters['status'] ?? ReportStatus::Verified->value;

        return MeetingReport::query()
            ->with(['meeting.school:id,name', 'meeting.program:id,name', 'meeting.group:id,name', 'tutor:id,name', 'review.reviewer:id,name'])
            ->whereIn('id', MeetingReport::query()->selectRaw('MAX(id)')->groupBy('meeting_id', 'tutor_id'))
            ->when($status !== 'all', fn (Builder $q) => $q->where('status', $status))
            ->when(filled($filters['tutor_id'] ?? null), fn (Builder $q) => $q->where('tutor_id', $filters['tutor_id']))
            ->when(filled($filters['school_id'] ?? null), fn (Builder $q) => $q->whereHas('meeting', fn ($m) => $m->where('school_id', $filters['school_id'])))
            ->orderByDesc('submitted_at')->orderByDesc('id');
    }

    /** Seluruh versi laporan yang sama, terbaru dulu. */
    public static function versions(MeetingReport $report): Collection
    {
        return MeetingReport::query()->with(['review.reviewer:id,name', 'reopener:id,name'])
            ->where('meeting_id', $report->meeting_id)->where('tutor_id', $report->tutor_id)->orderByDesc('version')->get();
    }

    public static function reopen(MeetingReport $report, string $reason): MeetingReport
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ApiException::validation('Alasan wajib diisi.', ['reason' => ['Tulis alasan pembukaan kembali.']]);
        }

        $new = DB::transaction(function () use ($report, $reason) {
            $report = MeetingReport::query()->lockForUpdate()->findOrFail($report->id);
            $latest = (int) MeetingReport::query()->where('meeting_id', $report->meeting_id)->where('tutor_id', $report->tutor_id)->max('version');

            if ($report->version !== $latest) {
                throw ApiException::conflict("Hanya laporan versi terbaru (v{$latest}) yang dapat dibuka kembali.", [], 'NOT_LATEST_VERSION');
            }
            if ($report->status !== ReportStatus::Verified) {
                throw ApiException::conflict('Hanya laporan berstatus Terverifikasi yang dapat dibuka kembali.', [], 'REPORT_NOT_VERIFIED');
            }

            $new = MeetingReport::query()->create([
                'meeting_id' => $report->meeting_id, 'tutor_id' => $report->tutor_id, 'version' => $latest + 1,
                'status' => ReportStatus::NeedsRevision, 'snapshot' => $report->snapshot, 'result' => $report->result,
                'is_late' => $report->is_late, 'no_attendance' => $report->no_attendance, 'submitted_at' => $report->submitted_at,
                'reopened_from_id' => $report->id, 'reopened_by' => auth()->id(), 'reopened_at' => now(), 'reopen_reason' => $reason,
            ]);

            Audit::record('meeting_report.reopened', $new, ['Versi' => $report->version, 'Status' => ReportStatus::Verified->label()],
                ['Versi' => $new->version, 'Status' => ReportStatus::NeedsRevision->label()], $reason);

            return $new;
        });

        $new->load(['tutor.user', 'meeting.school:id,name']);
        $date = $new->meeting->date->format('d/m/Y');
        $message = "Laporan Pertemuan {$date} ({$new->meeting->school?->name}) dibuka kembali oleh Owner. Alasan: {$reason}";
        if ($new->tutor?->user) {
            Notifier::send($new->tutor->user, new EdukomNotification('meeting_report.reopened', 'Laporan dibuka kembali', $message, 'meeting_report', $new->id, "/tentor/jadwal/{$new->meeting_id}/laporan"));
        }
        Notifier::send(Recipients::admins(), new EdukomNotification('meeting_report.reopened', 'Laporan dibuka kembali', "{$message} (Tentor: {$new->tutor?->name})", 'meeting_report', $new->id, '/admin/verifikasi-laporan?status=needs_revision'));

        return $new;
    }
}
