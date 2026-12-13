<?php

namespace App\Domain\Replacement;

use App\Domain\Audit\Audit;
use App\Domain\Files\FileRules;
use App\Domain\Notification\Notifier;
use App\Domain\Notification\Recipients;
use App\Domain\Policy\PolicyParameters;
use App\Enums\LeaveKind;
use App\Enums\LeaveStatus;
use App\Enums\ReplacementCause;
use App\Enums\ReplacementStatus;
use App\Enums\SubstituteItemStatus;
use App\Exceptions\ApiException;
use App\Models\LeaveRequest;
use App\Models\Meeting;
use App\Models\ReplacementCase;
use App\Models\SubstituteRequest;
use App\Models\Tutor;
use App\Notifications\EdukomNotification;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Pengajuan izin oleh Tentor (TN-09, TN-10). Terencana atau mendesak ditentukan server dari `planned_leave_deadline`;
 * tiap Pertemuan membentuk satu Kasus Penggantian dan penugasan baru berubah saat Admin mengesahkan (AD-16).
 */
class LeaveRequests
{
    public const REASON_TYPES = ['sick', 'other'];

    /** Batas izin terencana untuk satu Pertemuan; null bila parameter belum diatur (semua izin terencana). */
    public static function plannedDeadline(Meeting $m): ?CarbonImmutable
    {
        $d = app(PolicyParameters::class)->getOrNull('planned_leave_deadline');

        return is_array($d) ? $m->date->toImmutable()->subDays((int) $d['days_before'])->setTimeFromTimeString((string) ($d['time'] ?? '23:59')) : null;
    }

    /** @param  iterable<Meeting>  $meetings */
    public static function kindFor(iterable $meetings): LeaveKind
    {
        foreach ($meetings as $m) {
            $deadline = self::plannedDeadline($m);
            if ($deadline !== null && now()->gt($deadline)) {
                return LeaveKind::Urgent;
            }
        }

        return LeaveKind::Planned;
    }

    /** Apakah Admin sedang dalam jam layanan (parameter `admin_service_hours`; belum diatur = selalu layanan). */
    public static function adminInService(?CarbonImmutable $at = null): bool
    {
        $h = app(PolicyParameters::class)->getOrNull('admin_service_hours');
        if (! is_array($h)) {
            return true;
        }
        $at ??= CarbonImmutable::now('Asia/Jakarta');
        $time = $at->format('H:i');

        return in_array($at->dayOfWeekIso, array_map('intval', $h['days']), true) && $time >= substr((string) $h['start'], 0, 5) && $time < substr((string) $h['end'], 0, 5);
    }

    /**
     * @param  list<Meeting>  $meetings  Pertemuan milik tentor (sudah dibatasi `CurrentTutor::meetings`)
     */
    public static function submit(Tutor $tutor, array $meetings, string $reason, string $reasonType, ?UploadedFile $attachment = null): LeaveRequest
    {
        $reason = trim($reason);
        if ($meetings === []) {
            throw ApiException::validation('Pilih sedikitnya satu Pertemuan.', ['meeting_ids' => ['Pilih Pertemuan yang akan diizinkan.']]);
        }
        if ($reason === '') {
            throw ApiException::validation('Alasan wajib diisi.', ['reason' => ['Tulis alasan izin.']]);
        }
        if (! in_array($reasonType, self::REASON_TYPES, true)) {
            throw ApiException::validation('Jenis alasan tidak valid.', ['reason_type' => ['Pilih sakit atau lainnya.']]);
        }

        foreach ($meetings as $m) {
            if (Replacements::startsAt($m)->lte(now())) {
                throw ApiException::conflict('Pertemuan '.$m->date->format('d/m/Y').' sudah dimulai; perubahan hanya melalui koreksi Admin.', [], 'MEETING_STARTED');
            }
            if (ReplacementCase::query()->where('meeting_id', $m->id)->whereIn('status', array_map(fn ($s) => $s->value, ReplacementStatus::open()))->exists()) {
                throw ApiException::conflict('Pertemuan '.$m->date->format('d/m/Y').' sudah berada pada pengajuan yang masih aktif.', [], 'LEAVE_ALREADY_ACTIVE');
            }
            // Tentor Pengganti tidak mengajukan izin atas Pertemuan yang ia gantikan (AC-TN-09.7).
            if (ReplacementCase::query()->where('meeting_id', $m->id)->where('candidate_tutor_id', $tutor->id)->where('status', ReplacementStatus::Approved->value)->exists()) {
                throw ApiException::conflict('Pertemuan '.$m->date->format('d/m/Y').' adalah penggantian; perubahannya dilakukan melalui Admin.', [], 'SUBSTITUTE_CANNOT_LEAVE');
            }
        }

        $kind = self::kindFor($meetings);
        if ($kind === LeaveKind::Urgent && $reasonType === 'sick' && $attachment === null) {
            throw ApiException::validation('Izin sakit wajib disertai surat keterangan dokter.', ['attachment' => ['Lampirkan surat keterangan dokter.']]);
        }
        if ($attachment !== null && ($msg = FileRules::reject($attachment)) !== null) {
            throw ApiException::validation($msg, ['attachment' => [$msg]]);
        }

        return DB::transaction(function () use ($tutor, $meetings, $reason, $reasonType, $attachment, $kind) {
            $path = $attachment !== null ? Storage::putFile('leave-attachments', $attachment) : null;
            $leave = LeaveRequest::query()->create(['tutor_id' => $tutor->id, 'kind' => $kind, 'reason' => $reason, 'reason_type' => $reasonType, 'attachment_path' => $path,
                'attachment_name' => $attachment !== null ? mb_substr($attachment->getClientOriginalName(), 0, 200) : null, 'status' => LeaveStatus::Pending, 'submitted_at' => now()]);
            foreach ($meetings as $m) {
                ReplacementCase::query()->create(['meeting_id' => $m->id, 'original_tutor_id' => $tutor->id, 'cause' => ReplacementCause::Leave, 'leave_request_id' => $leave->id,
                    'is_urgent' => $kind === LeaveKind::Urgent, 'status' => ReplacementStatus::WaitingSubstitute]);
            }
            Audit::record('leave.submitted', $leave, null, ['Tentor' => $tutor->name, 'Jenis' => $kind === LeaveKind::Urgent ? 'Mendesak (Mendadak)' : 'Terencana', 'Pertemuan' => count($meetings)], $reason);

            $count = count($meetings);
            if ($kind === LeaveKind::Urgent) {
                $inService = self::adminInService();
                $to = $inService ? Recipients::admins() : Recipients::owners();
                Notifier::send($to, new EdukomNotification('leave.urgent_submitted', 'Izin mendesak (Mendadak)', "{$tutor->name} mengajukan izin mendesak untuk {$count} Pertemuan".($inService ? '.' : ' di luar jam layanan Admin; mohon ditangani Owner.'), 'leave_request', $leave->id, $inService ? '/admin/pengesahan-pengganti' : null));
            } else {
                Notifier::send(Recipients::admins(), new EdukomNotification('leave.submitted', 'Pengajuan izin baru', "{$tutor->name} mengajukan izin untuk {$count} Pertemuan.", 'leave_request', $leave->id, '/admin/pengesahan-pengganti'));
            }

            return $leave;
        });
    }

    /** Tarik pengajuan selama belum ada Pertemuan yang disetujui; calon yang sudah diminta diberi tahu (AC-TN-09.5). */
    public static function withdraw(LeaveRequest $leave): LeaveRequest
    {
        return DB::transaction(function () use ($leave) {
            $leave = LeaveRequest::query()->with(['tutor', 'cases.meeting'])->lockForUpdate()->findOrFail($leave->id);
            $cases = $leave->cases;
            if ($leave->status !== LeaveStatus::Pending || $cases->contains(fn ($c) => $c->status === ReplacementStatus::Approved)) {
                throw ApiException::conflict('Pengajuan sudah disetujui atau diputuskan dan tidak dapat ditarik.', [], 'LEAVE_NOT_WITHDRAWABLE');
            }
            $touched = [];
            foreach ($cases as $c) {
                if (! in_array($c->status, ReplacementStatus::open(), true)) {
                    continue;
                }
                foreach ($c->items()->whereIn('status', [SubstituteItemStatus::WaitingResponse->value, SubstituteItemStatus::Accepted->value])->with('request.candidate.user')->get() as $i) {
                    $i->forceFill(['status' => SubstituteItemStatus::Cancelled])->save();
                    $touched[$i->request->id] = $i->request;
                    $user = $i->request->candidate?->user;
                    if ($user !== null) {
                        Notifier::send($user, new EdukomNotification('substitute_request.withdrawn', 'Permintaan pengganti dibatalkan', "{$leave->tutor->name} menarik izin untuk Pertemuan {$c->meeting->date->format('d/m/Y')}; permintaan kepada Anda dibatalkan.", 'replacement_case', $c->id));
                    }
                }
                $c->forceFill(['status' => ReplacementStatus::Withdrawn, 'candidate_tutor_id' => null])->save();
            }
            foreach ($touched as $req) {
                self::closeRequest($req);
            }
            $leave->forceFill(['status' => LeaveStatus::Withdrawn, 'withdrawn_at' => now()])->save();
            Audit::record('leave.withdrawn', $leave, null, ['Tentor' => $leave->tutor->name]);
            Notifier::send(Recipients::admins(), new EdukomNotification('leave.withdrawn', 'Izin ditarik', "{$leave->tutor->name} menarik pengajuan izin.", 'leave_request', $leave->id, '/admin/pengesahan-pengganti'));

            return $leave;
        });
    }

    private static function closeRequest(SubstituteRequest $r): void
    {
        $r = SubstituteRequest::query()->find($r->id);
        if ($r === null || $r->items()->where('status', SubstituteItemStatus::WaitingResponse->value)->exists()) {
            return;
        }
        $answered = $r->items()->whereIn('status', [SubstituteItemStatus::Accepted->value, SubstituteItemStatus::Declined->value])->exists();
        $r->forceFill(['status' => $answered ? 'answered' : 'cancelled'])->save();
    }

    /** @return array<string, mixed> */
    public static function resource(LeaveRequest $l): array
    {
        $l->loadMissing('cases.meeting.school:id,name');

        return ['id' => $l->id, 'kind' => $l->kind->value, 'kind_label' => $l->kind === LeaveKind::Urgent ? 'Mendesak (Mendadak)' : 'Terencana', 'is_urgent' => $l->kind === LeaveKind::Urgent,
            'reason' => $l->reason, 'reason_type' => $l->reason_type, 'status' => $l->status->value, 'status_label' => $l->status->label(), 'has_attachment' => $l->attachment_path !== null,
            'decision_note' => $l->decision_note, 'submitted_at' => $l->submitted_at->toIso8601String(),
            'can_withdraw' => $l->status === LeaveStatus::Pending && ! $l->cases->contains(fn ($c) => $c->status === ReplacementStatus::Approved),
            'cases' => $l->cases->map(fn ($c) => ['case_id' => $c->id, 'meeting_id' => $c->meeting_id, 'date' => $c->meeting->date->toDateString(), 'time' => substr((string) $c->meeting->starts_at, 0, 5).'–'.substr((string) $c->meeting->ends_at, 0, 5),
                'school' => $c->meeting->school->name, 'status' => $c->status->value, 'status_label' => $c->status->label()])->values()];
    }
}
