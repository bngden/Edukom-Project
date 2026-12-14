<?php

namespace App\Domain\Replacement;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Domain\Notification\Recipients;
use App\Enums\ReplacementCause;
use App\Enums\ReplacementKind;
use App\Enums\ReplacementStatus;
use App\Exceptions\ApiException;
use App\Models\ReplacementCase;
use App\Models\SubstituteRequestItem;
use App\Models\Tutor;
use App\Notifications\EdukomNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Keputusan Owner atas izin: izin mendesak di luar jam layanan Admin (OW-04) dan kasus tanpa pengganti yang
 * dieskalasi (OW-05). Pemeriksaan kelayakan dan penolakan memakai logika Admin (`Replacements`, `NoSubstitute`).
 */
class OwnerLeaveDecisions
{
    public const DECISIONS = ['assign', 'reschedule', 'cancel'];

    public static function inAdminService(): bool
    {
        return LeaveRequests::adminInService();
    }

    /**
     * Izin mendesak yang belum diputuskan; hanya terlihat di luar jam layanan Admin (AC-OW-04.1).
     *
     * @return Builder<ReplacementCase>
     */
    public static function urgentQueue(): Builder
    {
        $q = Replacements::queue(['status' => 'open'])
            ->where('replacement_cases.is_urgent', true)
            ->where('replacement_cases.cause', ReplacementCause::Leave->value)
            ->where('replacement_cases.status', '!=', ReplacementStatus::Escalated->value);

        return self::inAdminService() ? $q->whereRaw('1 = 0') : $q;
    }

    /**
     * Kasus Dieskalasi, Pertemuan terdekat dahulu (AC-OW-05.1).
     *
     * @return Builder<ReplacementCase>
     */
    public static function escalatedQueue(): Builder
    {
        return NoSubstitute::queue('escalated')->with(['candidate:id,name']);
    }

    /**
     * Riwayat permintaan pengganti pada kasus (AC-OW-05.1).
     *
     * @return Collection<int, array{candidate: string, status: string, responded_at: ?string, note: ?string}>
     */
    public static function history(ReplacementCase $case): Collection
    {
        return SubstituteRequestItem::query()->with('request.candidate:id,name')->where('replacement_case_id', $case->id)->orderBy('id')->get()
            ->map(fn (SubstituteRequestItem $i) => [
                'candidate' => $i->request?->candidate?->name ?? '-',
                'status' => $i->status->label(),
                'responded_at' => $i->responded_at?->toIso8601String(),
                'note' => $i->note,
            ]);
    }

    /**
     * Calon yang layak untuk ditetapkan (AC-OW-05.2).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function eligibleCandidates(ReplacementCase $case): Collection
    {
        return Replacements::candidates($case)->where('eligible', true)->values();
    }

    private static function guardUrgent(ReplacementCase $case): void
    {
        if (self::inAdminService()) {
            throw ApiException::conflict('Admin sedang dalam jam layanan; izin mendesak diproses Admin.', [], 'ADMIN_IN_SERVICE');
        }
        if (! $case->is_urgent || $case->cause !== ReplacementCause::Leave) {
            throw ApiException::conflict('Hanya izin mendesak yang dapat diproses Owner.', [], 'NOT_URGENT_LEAVE');
        }
    }

    /**
     * Sahkan pengganti (AC-OW-04.2, 04.3): pemeriksaan kelayakan sama dengan Admin.
     */
    public static function approve(ReplacementCase $case, ReplacementKind $kind): ReplacementCase
    {
        $case = ReplacementCase::query()->with(['meeting.school:id,name', 'originalTutor:id,name', 'candidate:id,name'])->findOrFail($case->id);
        self::guardUrgent($case);

        $result = Replacements::approveMany([$case->id], $kind);
        if ($result['failed'] !== []) {
            $reasons = $result['failed'][0]['reasons'];
            throw ApiException::conflict('Pengganti belum dapat disahkan: '.implode(' ', $reasons), ['reasons' => $reasons], 'CASE_NOT_APPROVABLE');
        }

        $case->refresh();
        self::tellAdmins($case, 'Owner mengesahkan pengganti izin mendesak', "{$case->originalTutor->name} → {$case->candidate?->name} pada {$case->meeting->date->format('d/m/Y')} {$case->meeting->timeLabel()}.");

        return $case;
    }

    /**
     * Tolak izin dengan alasan baku (AC-OW-04.2): Pertemuan kembali kepada tentor asal.
     */
    public static function reject(ReplacementCase $case, int $reasonId, ?string $note): ReplacementCase
    {
        $case = ReplacementCase::query()->with(['meeting.school:id,name', 'originalTutor:id,name', 'candidate.user'])->findOrFail($case->id);
        self::guardUrgent($case);
        $candidate = $case->candidate;

        $case = Replacements::rejectLeave($case, $reasonId, $note);
        if ($candidate !== null) {
            Replacements::notify($candidate, 'replacement.leave_rejected_candidate', 'Penggantian dibatalkan', "Izin untuk Pertemuan {$case->meeting->date->format('d/m/Y')} ditolak Owner; Anda tidak jadi menggantikan.", $case);
        }
        self::tellAdmins($case, 'Owner menolak izin mendesak', "Izin {$case->originalTutor->name} untuk {$case->meeting->date->format('d/m/Y')} {$case->meeting->timeLabel()} ditolak; tentor asal tetap bertugas.");

        return $case;
    }

    /**
     * Keputusan atas kasus tanpa pengganti (AC-OW-05.2, 05.3): catatan wajib.
     * Tetapkan Pengganti berlaku langsung; Jadwalkan Ulang dan Batalkan diteruskan kepada Admin untuk dicatat pada jadwal.
     */
    public static function decide(ReplacementCase $case, string $decision, string $note, ?int $candidateId = null): ReplacementCase
    {
        $note = trim($note);
        if (! in_array($decision, self::DECISIONS, true)) {
            throw ApiException::validation('Keputusan tidak dikenal.', ['decision' => ['Pilih Tetapkan Pengganti, Jadwalkan Ulang, atau Batalkan.']]);
        }
        if ($note === '') {
            throw ApiException::validation('Catatan wajib diisi.', ['note' => ['Tulis catatan keputusan.']]);
        }

        return DB::transaction(function () use ($case, $decision, $note, $candidateId) {
            $locked = ReplacementCase::query()->lockForUpdate()->findOrFail($case->id);
            if ($locked->status !== ReplacementStatus::Escalated) {
                throw ApiException::conflict('Hanya kasus yang diteruskan kepada Owner yang dapat diputuskan.', [], 'CASE_STATE_CONFLICT');
            }

            if ($decision === 'assign') {
                if ($candidateId === null) {
                    throw ApiException::validation('Pilih tentor pengganti.', ['candidate_tutor_id' => ['Pilih tentor pengganti.']]);
                }
                $tutor = Tutor::query()->find($candidateId) ?? throw ApiException::validation('Tentor tidak ditemukan.', ['candidate_tutor_id' => ['Pilih tentor pengganti.']]);
                $locked = Replacements::assignDirect($locked, $tutor, ReplacementKind::Temporary, $note);
                $locked->forceFill(['owner_decision' => 'assign', 'owner_decision_note' => $note, 'owner_decided_by' => auth()->id(), 'owner_decided_at' => now()])->save();
                Audit::record('replacement.owner_decided', $locked, null, ['Keputusan' => 'Tetapkan pengganti', 'Pengganti' => $tutor->name], $note);
                self::tellAdmins($locked, 'Owner menetapkan pengganti', "Pengganti {$tutor->name} ditetapkan untuk Pertemuan {$locked->meeting->date->format('d/m/Y')}.");

                return $locked;
            }

            return NoSubstitute::recordOwnerDecision($locked, $decision, $note);
        });
    }

    private static function tellAdmins(ReplacementCase $case, string $title, string $message): void
    {
        Notifier::send(Recipients::admins(), new EdukomNotification('replacement.owner_processed', $title, $message, 'replacement_case', $case->id, '/admin/pengesahan-pengganti'));
    }
}
