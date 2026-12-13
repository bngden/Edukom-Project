<?php

namespace App\Domain\Replacement;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Domain\Notification\Recipients;
use App\Domain\Policy\PolicyParameters;
use App\Domain\Scheduling\MeetingChanges;
use App\Enums\LeaveStatus;
use App\Enums\MeetingCancelCategory;
use App\Enums\ReplacementStatus;
use App\Enums\SubstituteItemStatus;
use App\Exceptions\ApiException;
use App\Models\ReplacementCase;
use App\Notifications\EdukomNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Penanganan izin tanpa pengganti (AD-18): penanda Perlu Tindak Lanjut, eskalasi ke Owner, dan pencatatan
 * penjadwalan ulang atau pembatalan setelah Owner memutuskan.
 */
class NoSubstitute
{
    /**
     * Batas eskalasi dari parameter Owner: terencana = N hari sebelum pada jam tertentu; mendesak = N jam sebelum mulai.
     * Null bila parameter belum dikonfigurasi (tidak ada eskalasi otomatis).
     */
    public static function escalationDeadline(ReplacementCase $case): ?CarbonImmutable
    {
        $p = app(PolicyParameters::class)->getOrNull('escalation_deadline');
        if (! is_array($p)) {
            return null;
        }
        $start = Replacements::startsAt($case->meeting);

        if ($case->is_urgent) {
            return isset($p['urgent_hours_before']) ? $start->subHours((int) $p['urgent_hours_before']) : null;
        }
        $planned = $p['planned'] ?? null;
        if (! is_array($planned)) {
            return null;
        }

        return $case->meeting->date->toImmutable()->subDays((int) $planned['days_before'])->setTimeFromTimeString($planned['time'] ?? '23:59');
    }

    /**
     * Kasus yang belum berpengganti dan perlu diawasi Admin, terdekat dahulu (AC-AD-18.1).
     *
     * @return Builder<ReplacementCase>
     */
    public static function queue(string $status = 'open'): Builder
    {
        $statuses = match ($status) {
            'escalated' => [ReplacementStatus::Escalated],
            'follow_up' => [ReplacementStatus::NeedsFollowUp],
            default => [ReplacementStatus::NeedsFollowUp, ReplacementStatus::Escalated],
        };

        return ReplacementCase::query()->select('replacement_cases.*')->join('meetings', 'meetings.id', '=', 'replacement_cases.meeting_id')
            ->with(['meeting.school:id,name', 'meeting.program:id,name', 'meeting.group:id,name', 'originalTutor:id,name', 'leaveRequest'])
            ->whereIn('replacement_cases.status', array_map(fn ($s) => $s->value, $statuses))
            ->orderBy('meetings.date')->orderBy('meetings.starts_at')->orderBy('replacement_cases.id');
    }

    /**
     * Kasus menunggu pengganti tanpa satu pun calon layak menjadi Perlu Tindak Lanjut (AC-AD-18.1).
     */
    public static function flagWithoutCandidates(): int
    {
        $n = 0;
        foreach (ReplacementCase::query()->with('meeting')->where('status', ReplacementStatus::WaitingSubstitute)->get() as $case) {
            if (Replacements::candidates($case)->where('eligible', true)->isEmpty()) {
                $case->forceFill(['status' => ReplacementStatus::NeedsFollowUp])->save();
                $n++;
            }
        }

        return $n;
    }

    /**
     * Eskalasi otomatis kasus yang melewati batas eskalasi (AC-AD-18.2).
     */
    public static function autoEscalate(): int
    {
        $n = 0;
        $cases = ReplacementCase::query()->with(['meeting.school:id,name', 'originalTutor:id,name'])
            ->whereIn('status', [ReplacementStatus::WaitingSubstitute, ReplacementStatus::WaitingConfirmation, ReplacementStatus::NeedsFollowUp])->get();

        foreach ($cases as $case) {
            $deadline = self::escalationDeadline($case);
            if ($deadline !== null && now()->gte($deadline) && now()->lt(Replacements::startsAt($case->meeting))) {
                DB::transaction(function () use ($case) {
                    self::moveToEscalated($case, null, true);
                });
                $n++;
            }
        }

        return $n;
    }

    /**
     * Admin meneruskan lebih awal dengan catatan hasil koordinasi (AC-AD-18.2).
     */
    public static function escalate(ReplacementCase $case, string $note): ReplacementCase
    {
        $note = trim($note);
        if ($note === '') {
            throw ApiException::validation('Catatan koordinasi wajib diisi.', ['note' => ['Tulis hasil koordinasi sebelum meneruskan ke Owner.']]);
        }

        return DB::transaction(function () use ($case, $note) {
            $case = ReplacementCase::query()->with(['meeting.school:id,name', 'originalTutor:id,name'])->lockForUpdate()->findOrFail($case->id);
            if (! in_array($case->status, [ReplacementStatus::WaitingSubstitute, ReplacementStatus::WaitingConfirmation, ReplacementStatus::NeedsFollowUp], true)) {
                throw ApiException::conflict('Kasus berstatus '.$case->status->label().' dan tidak dapat diteruskan.', [], 'CASE_STATE_CONFLICT');
            }

            return self::moveToEscalated($case, $note, false);
        });
    }

    private static function moveToEscalated(ReplacementCase $case, ?string $note, bool $auto): ReplacementCase
    {
        $case->items()->where('status', SubstituteItemStatus::WaitingResponse)->update(['status' => SubstituteItemStatus::Cancelled]);
        $case->forceFill(['status' => ReplacementStatus::Escalated, 'candidate_tutor_id' => null, 'escalated_at' => now(), 'escalated_auto' => $auto, 'escalation_note' => $note])->save();
        Audit::record($auto ? 'replacement.escalated_auto' : 'replacement.escalated', $case, null, ['Tentor asal' => $case->originalTutor->name], $note);
        Notifier::send(Recipients::owners(), new EdukomNotification('replacement.escalated', 'Izin tanpa pengganti diteruskan',
            "{$case->originalTutor->name} · {$case->meeting->school->name} · {$case->meeting->date->format('d/m/Y')} {$case->meeting->timeLabel()} belum memperoleh pengganti.",
            'replacement_case', $case->id));
        Replacements::notify($case->originalTutor, 'replacement.escalated_notice', 'Izin Anda diteruskan kepada Owner', "Pertemuan {$case->meeting->date->format('d/m/Y')} belum memperoleh pengganti dan diteruskan kepada Owner.", $case);

        return $case;
    }

    /**
     * Keputusan Owner. Antarmukanya milik modul Owner (OW-05, ditunda); fungsi ini disediakan agar sisi Admin dapat diuji.
     */
    public static function recordOwnerDecision(ReplacementCase $case, string $decision, ?string $note = null): ReplacementCase
    {
        if (! in_array($decision, ['reschedule', 'cancel'], true)) {
            throw ApiException::validation('Keputusan harus penjadwalan ulang atau pembatalan.', ['decision' => ['Pilih reschedule atau cancel.']]);
        }

        return DB::transaction(function () use ($case, $decision, $note) {
            $case = ReplacementCase::query()->lockForUpdate()->findOrFail($case->id);
            if ($case->status !== ReplacementStatus::Escalated) {
                throw ApiException::conflict('Hanya kasus yang diteruskan kepada Owner yang dapat diputuskan.', [], 'CASE_STATE_CONFLICT');
            }
            $case->forceFill(['owner_decision' => $decision, 'owner_decision_note' => $note, 'owner_decided_by' => auth()->id(), 'owner_decided_at' => now()])->save();
            Audit::record('replacement.owner_decided', $case, null, ['Keputusan' => $decision === 'cancel' ? 'Batalkan' : 'Jadwalkan ulang'], $note);
            Notifier::send(Recipients::admins(), new EdukomNotification('replacement.owner_decided', 'Owner memutuskan kasus tanpa pengganti',
                'Catat keputusan pada jadwal dan sampaikan kepada sekolah mitra.', 'replacement_case', $case->id, '/admin/tanpa-pengganti'));

            return $case;
        });
    }

    /**
     * Admin mencatat keputusan Owner pada jadwal (AC-AD-18.3): penjadwalan ulang atau pembatalan. Penyampaian kepada sekolah di luar sistem.
     *
     * @param  array{date?: ?string, starts_at?: ?string, reason?: ?string, coordination_result?: ?string}  $data
     */
    public static function applyDecision(ReplacementCase $case, array $data): ReplacementCase
    {
        return DB::transaction(function () use ($case, $data) {
            $case = ReplacementCase::query()->with(['meeting', 'leaveRequest'])->lockForUpdate()->findOrFail($case->id);
            if ($case->status !== ReplacementStatus::Escalated) {
                throw ApiException::conflict('Kasus belum diteruskan kepada Owner.', [], 'CASE_STATE_CONFLICT');
            }
            if ($case->owner_decision === null) {
                throw ApiException::conflict('Owner belum memutuskan kasus ini.', [], 'OWNER_DECISION_REQUIRED');
            }

            if ($case->owner_decision === 'reschedule') {
                if (blank($data['date'] ?? null) || blank($data['starts_at'] ?? null)) {
                    throw ApiException::validation('Tanggal dan jam baru wajib diisi.', ['date' => ['Isi tanggal dan jam baru.']]);
                }
                MeetingChanges::reschedule($case->meeting, $data['date'], $data['starts_at'], $data['reason'] ?? $case->owner_decision_note);
                $status = ReplacementStatus::Rescheduled;
            } else {
                MeetingChanges::cancel($case->meeting, MeetingCancelCategory::Edukom, (string) ($data['reason'] ?? $case->owner_decision_note ?? ''), (string) ($data['coordination_result'] ?? ''));
                $status = ReplacementStatus::Cancelled;
            }

            $case->forceFill(['status' => $status, 'outcome_at' => now(), 'outcome_note' => $data['coordination_result'] ?? $data['reason'] ?? null, 'decided_by' => auth()->id(), 'decided_at' => now()])->save();
            $case->leaveRequest?->forceFill(['status' => LeaveStatus::Approved, 'decided_by' => auth()->id(), 'decided_at' => now()])->save();
            Audit::record('replacement.decision_applied', $case, null, ['Hasil' => $status->label()], $data['coordination_result'] ?? $data['reason'] ?? null);
            Replacements::notify($case->originalTutor()->first(), 'replacement.outcome', 'Hasil penanganan izin', "Pertemuan {$case->meeting->date->format('d/m/Y')} {$status->label()}.", $case);

            return $case;
        });
    }
}
