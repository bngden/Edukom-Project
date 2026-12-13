<?php

namespace App\Domain\Replacement;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Domain\Notification\Recipients;
use App\Domain\Policy\PolicyParameters;
use App\Domain\Tutor\TutorAvailabilities;
use App\Enums\AvailabilityStatus;
use App\Enums\LeaveStatus;
use App\Enums\MeetingStatus;
use App\Enums\ReplacementCause;
use App\Enums\ReplacementKind;
use App\Enums\ReplacementStatus;
use App\Enums\SubstituteItemStatus;
use App\Enums\TutorStatus;
use App\Exceptions\ApiException;
use App\Models\LeaveRejectionReason;
use App\Models\LeaveRequest;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use App\Models\ReplacementCase;
use App\Models\SubstituteRequestItem;
use App\Models\Tutor;
use App\Notifications\EdukomNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Peninjauan izin dan pengesahan tentor pengganti (AD-16). Satu-satunya tempat perubahan pelaksana Pertemuan
 * disahkan; perubahan hanya berlaku pada status Disetujui.
 */
class Replacements
{
    /** Pengingat dikirim bila batas keputusan tinggal sekian menit (AC-AD-16.8). */
    public const REMINDER_WINDOW_MINUTES = 60;

    public static function startsAt(Meeting $meeting): CarbonImmutable
    {
        return $meeting->date->toImmutable()->setTimeFromTimeString((string) $meeting->starts_at);
    }

    /**
     * Batas keputusan Admin = jam mulai dikurangi parameter `admin_leave_decision_minutes`.
     */
    public static function decisionDeadline(Meeting $meeting): CarbonImmutable
    {
        $minutes = (int) (app(PolicyParameters::class)->getOrNull('admin_leave_decision_minutes') ?? 120);

        return self::startsAt($meeting)->subMinutes($minutes);
    }

    /**
     * Antrean: izin mendesak dan Pertemuan terdekat di atas (AC-AD-16.1).
     *
     * @param  array{status?: ?string, cause?: ?string, tutor_id?: ?int, school_id?: ?int}  $filters
     * @return Builder<ReplacementCase>
     */
    public static function queue(array $filters = []): Builder
    {
        $status = $filters['status'] ?? 'open';

        return ReplacementCase::query()
            ->select('replacement_cases.*')
            ->join('meetings', 'meetings.id', '=', 'replacement_cases.meeting_id')
            ->with(['meeting.school:id,name', 'meeting.program:id,name', 'meeting.group:id,name', 'originalTutor:id,name', 'candidate:id,name', 'leaveRequest.rejectionReason:id,name', 'rejectionReason:id,name'])
            ->when($status === 'open', fn (Builder $q) => $q->whereIn('replacement_cases.status', array_map(fn ($s) => $s->value, ReplacementStatus::open())))
            ->when($status !== 'open' && $status !== 'all', fn (Builder $q) => $q->where('replacement_cases.status', $status))
            ->when(filled($filters['cause'] ?? null), fn (Builder $q) => $q->where('replacement_cases.cause', $filters['cause']))
            ->when(filled($filters['tutor_id'] ?? null), fn (Builder $q) => $q->where('replacement_cases.original_tutor_id', $filters['tutor_id']))
            ->when(filled($filters['school_id'] ?? null), fn (Builder $q) => $q->where('meetings.school_id', $filters['school_id']))
            ->orderByDesc('replacement_cases.is_urgent')->orderBy('meetings.date')->orderBy('meetings.starts_at')->orderBy('replacement_cases.id');
    }

    /**
     * Calon pengganti aktif, diperingkat: layak lebih dulu, yang sudah bersedia lebih dulu, lalu jarak terdekat (AC-AD-16.2).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function candidates(ReplacementCase $case): Collection
    {
        $meeting = $case->meeting()->with('school:id,name')->firstOrFail();
        $willing = $case->items()->where('status', SubstituteItemStatus::Accepted)->with('request')->get()->pluck('request.candidate_tutor_id')->all();

        return Tutor::query()->with('statusChanges')->where('id', '!=', $case->original_tutor_id)->orderBy('name')->get()
            ->filter(fn (Tutor $t) => $t->statusOn($meeting->date) === TutorStatus::Active)
            ->map(function (Tutor $t) use ($meeting, $willing) {
                $problems = self::scheduleProblems($meeting, $t);
                $km = $t->distanceTo($meeting->school)?->km;
                $availability = TutorAvailabilities::statusForMeeting($t, $meeting);

                return ['id' => $t->id, 'name' => $t->name, 'willing' => in_array($t->id, $willing, true), 'availability' => $availability->label(), 'availability_rank' => $availability === AvailabilityStatus::Available ? 0 : ($availability === AvailabilityStatus::NotFilled ? 1 : 2), 'distance_km' => $km === null ? null : (float) $km,
                    'eligible' => $problems === [], 'problems' => $problems];
            })
            ->sortBy([['eligible', 'desc'], ['willing', 'desc'], ['availability_rank', 'asc'], fn ($a, $b) => ($a['distance_km'] ?? 9999) <=> ($b['distance_km'] ?? 9999), ['name', 'asc']])
            ->values()
            ->map(fn (array $c, int $i) => $c + ['rank' => $i + 1]);
    }

    /**
     * Bentrok jadwal, jeda antarsekolah, dan penugasan ganda calon pada Pertemuan (AC-AD-16.3).
     *
     * @return list<string>
     */
    public static function scheduleProblems(Meeting $meeting, Tutor $candidate): array
    {
        $gap = (int) (app(PolicyParameters::class)->getOrNull('inter_school_gap_warning_minutes') ?? 0);
        $problems = [];

        if (MeetingTutor::query()->where('meeting_id', $meeting->id)->where('tutor_id', $candidate->id)->where('is_valid_assignment', true)->exists()) {
            $problems[] = 'Calon sudah ditugaskan pada Pertemuan ini.';
        }

        $others = Meeting::query()->with('school:id,name')->where('id', '!=', $meeting->id)->whereDate('date', $meeting->date->toDateString())
            ->where('status', '!=', MeetingStatus::Cancelled)
            ->whereHas('tutors', fn ($q) => $q->where('tutor_id', $candidate->id)->where('is_valid_assignment', true))->get();

        foreach ($others as $o) {
            if ($o->startMinutes() < $meeting->endMinutes() && $meeting->startMinutes() < $o->endMinutes()) {
                $problems[] = "Bentrok dengan Pertemuan di {$o->school?->name} pukul {$o->timeLabel()}.";
            } elseif ($o->school_id !== $meeting->school_id) {
                $between = $o->startMinutes() >= $meeting->endMinutes() ? $o->startMinutes() - $meeting->endMinutes() : $meeting->startMinutes() - $o->endMinutes();
                if ($between < $gap) {
                    $problems[] = "Jeda dengan Pertemuan di {$o->school?->name} hanya {$between} menit (minimal {$gap} menit).";
                }
            }
        }

        return $problems;
    }

    /**
     * Pemeriksaan kelayakan sebelum pengesahan: aktif, bersedia, tidak bentrok, jeda cukup, belum ditugaskan.
     *
     * @return list<string>
     */
    public static function eligibility(ReplacementCase $case): array
    {
        $meeting = $case->meeting;
        $candidate = $case->candidate_tutor_id ? Tutor::query()->with('statusChanges')->find($case->candidate_tutor_id) : null;
        if ($candidate === null) {
            return ['Belum ada calon pengganti.'];
        }

        $problems = [];
        if ($candidate->statusOn($meeting->date) !== TutorStatus::Active) {
            $problems[] = "{$candidate->name} tidak berstatus Aktif pada tanggal Pertemuan.";
        }
        $willing = $case->is_direct && filled($case->willingness_note)
            || $case->items()->where('status', SubstituteItemStatus::Accepted)->whereHas('request', fn ($q) => $q->where('candidate_tutor_id', $candidate->id))->exists();
        if (! $willing) {
            $problems[] = "{$candidate->name} belum menyatakan bersedia.";
        }

        return array_merge($problems, self::scheduleProblems($meeting, $candidate));
    }

    /**
     * Pemrosesan setelah Pertemuan dimulai hanya sebagai koreksi beralasan dalam batas hari (AC-AD-16.10).
     *
     * @return bool true bila ini koreksi
     */
    private static function guardTiming(Meeting $meeting, ?string $correctionReason): bool
    {
        if (now()->lt(self::startsAt($meeting))) {
            return false;
        }

        $days = (int) (app(PolicyParameters::class)->getOrNull('retroactive_leave_correction_days') ?? 3);
        if (now()->gt($meeting->date->toImmutable()->endOfDay()->addDays($days))) {
            throw ApiException::conflict("Batas koreksi {$days} hari setelah Pertemuan sudah lewat.", [], 'CORRECTION_WINDOW_CLOSED');
        }
        if (blank($correctionReason)) {
            throw ApiException::validation('Alasan koreksi wajib diisi.', ['correction_reason' => ['Pertemuan sudah dimulai; tulis alasan koreksi.']]);
        }

        return true;
    }

    private static function lock(ReplacementCase $case, array $statuses): ReplacementCase
    {
        $case = ReplacementCase::query()->with(['meeting', 'originalTutor.user', 'candidate.user', 'leaveRequest'])->lockForUpdate()->findOrFail($case->id);
        if (! in_array($case->status, $statuses, true)) {
            throw ApiException::conflict('Kasus sudah berstatus '.$case->status->label().'.', [], 'CASE_STATE_CONFLICT');
        }

        return $case;
    }

    private static function reason(int $id): LeaveRejectionReason
    {
        $r = LeaveRejectionReason::query()->where('is_active', true)->find($id);
        if ($r === null) {
            throw ApiException::validation('Alasan penolakan tidak valid.', ['rejection_reason_id' => ['Pilih alasan dari daftar baku yang aktif.']]);
        }

        return $r;
    }

    /**
     * Tolak izin: Pertemuan kembali kepada tentor asal (AC-AD-16.2).
     */
    public static function rejectLeave(ReplacementCase $case, int $reasonId, ?string $note, ?string $correctionReason = null): ReplacementCase
    {
        return DB::transaction(function () use ($case, $reasonId, $note, $correctionReason) {
            $case = self::lock($case, ReplacementStatus::open());
            if ($case->cause !== ReplacementCause::Leave) {
                throw ApiException::conflict('Hanya kasus izin yang dapat ditolak; penggantian tentor nonaktif tetap harus dicarikan pengganti.', [], 'NOT_A_LEAVE_CASE');
            }
            $reason = self::reason($reasonId);
            $isCorrection = self::guardTiming($case->meeting, $correctionReason);

            self::cancelItems($case, SubstituteItemStatus::Cancelled);
            $case->forceFill(['status' => ReplacementStatus::Rejected, 'rejection_reason_id' => $reason->id, 'decision_note' => $note, 'candidate_tutor_id' => null,
                'decided_by' => auth()->id(), 'decided_at' => now(), 'is_correction' => $isCorrection, 'correction_reason' => $correctionReason])->save();
            Audit::record('replacement.leave_rejected', $case, ['Status' => ReplacementStatus::WaitingAdmin->label()], ['Alasan' => $reason->name, 'Tentor' => $case->originalTutor->name], $note);
            self::refreshLeave($case->leaveRequest, $reason->id, $note);
            self::notify($case->originalTutor, 'replacement.leave_rejected', 'Izin ditolak', "Izin untuk Pertemuan {$case->meeting->date->format('d/m/Y')} ditolak: {$reason->name}. Anda tetap bertugas.", $case);

            return $case;
        });
    }

    /**
     * Tolak calon: kasus kembali dicarikan pengganti lain (AC-AD-16.2).
     */
    public static function rejectCandidate(ReplacementCase $case, int $reasonId, ?string $note, ?string $correctionReason = null): ReplacementCase
    {
        return DB::transaction(function () use ($case, $reasonId, $note, $correctionReason) {
            $case = self::lock($case, [ReplacementStatus::WaitingAdmin]);
            $reason = self::reason($reasonId);
            $isCorrection = self::guardTiming($case->meeting, $correctionReason);
            $candidate = $case->candidate;

            SubstituteRequestItem::query()->where('replacement_case_id', $case->id)->where('status', SubstituteItemStatus::Accepted)
                ->update(['status' => SubstituteItemStatus::AdminRejected, 'rejection_reason_id' => $reason->id, 'note' => $note]);
            $case->forceFill(['status' => ReplacementStatus::WaitingSubstitute, 'candidate_tutor_id' => null, 'is_direct' => false, 'willingness_note' => null,
                'is_correction' => $isCorrection, 'correction_reason' => $correctionReason])->save();
            Audit::record('replacement.candidate_rejected', $case, null, ['Calon' => $candidate?->name, 'Alasan' => $reason->name], $note);
            if ($candidate) {
                self::notify($candidate, 'replacement.candidate_rejected', 'Pengganti tidak disahkan', "Penggantian Pertemuan {$case->meeting->date->format('d/m/Y')} tidak disahkan: {$reason->name}.", $case);
            }

            return $case;
        });
    }

    /**
     * Sahkan banyak kasus sekaligus. Sementara: tiap kasus berdiri sendiri; kasus gagal tetap menunggu beserta alasannya.
     * Tetap: seluruh kasus tentor asal pada program dan kelompok yang sama harus ikut dan semuanya lolos (AC-AD-16.4, 16.5).
     *
     * @param  list<int>  $caseIds
     * @return array{approved: list<int>, failed: list<array{case_id: int, reasons: list<string>}>}
     */
    public static function approveMany(array $caseIds, ReplacementKind $kind, ?string $correctionReason = null): array
    {
        $approved = [];
        $failed = [];
        $cases = ReplacementCase::query()->with(['meeting', 'candidate', 'originalTutor'])->whereIn('id', $caseIds)->get()->sortBy('id');

        if ($kind === ReplacementKind::Permanent) {
            $groups = $cases->groupBy(fn (ReplacementCase $c) => $c->original_tutor_id.'|'.$c->candidate_tutor_id.'|'.$c->meeting->program_id.'|'.$c->meeting->learning_group_id);
            foreach ($groups as $group) {
                $result = self::approvePermanentGroup($group, $correctionReason);
                $approved = array_merge($approved, $result['approved']);
                $failed = array_merge($failed, $result['failed']);
            }
        } else {
            foreach ($cases as $case) {
                try {
                    DB::transaction(function () use ($case, $kind, $correctionReason) {
                        $locked = self::lock($case, [ReplacementStatus::WaitingAdmin]);
                        $reasons = self::eligibility($locked);
                        if ($reasons !== []) {
                            throw new CaseNotApprovable($reasons);
                        }
                        self::apply($locked, $kind, $correctionReason);
                    });
                    $approved[] = $case->id;
                } catch (CaseNotApprovable $e) {
                    $failed[] = ['case_id' => $case->id, 'reasons' => $e->reasons];
                } catch (ApiException $e) {
                    $failed[] = ['case_id' => $case->id, 'reasons' => [$e->getMessage()]];
                }
            }
        }

        foreach (array_diff($caseIds, $cases->pluck('id')->all()) as $missing) {
            $failed[] = ['case_id' => (int) $missing, 'reasons' => ['Kasus tidak ditemukan.']];
        }

        return ['approved' => array_values($approved), 'failed' => $failed];
    }

    /**
     * @param  Collection<int, ReplacementCase>  $group
     * @return array{approved: list<int>, failed: list<array{case_id: int, reasons: list<string>}>}
     */
    private static function approvePermanentGroup(Collection $group, ?string $correctionReason): array
    {
        $first = $group->first();
        $reasons = [];

        $remaining = MeetingTutor::query()->where('tutor_id', $first->original_tutor_id)->where('is_valid_assignment', true)
            ->whereHas('meeting', fn ($m) => $m->where('status', MeetingStatus::Published)->where('program_id', $first->meeting->program_id)
                ->where('learning_group_id', $first->meeting->learning_group_id)->whereDate('date', '>=', min(today()->toDateString(), $first->meeting->date->toDateString())))
            ->pluck('meeting_id')->all();
        $uncovered = array_diff($remaining, $group->pluck('meeting_id')->all());
        if ($uncovered !== []) {
            $reasons[] = 'Penggantian Tetap harus mencakup seluruh Pertemuan tentor asal yang tersisa pada program dan kelompok yang sama ('.count($uncovered).' Pertemuan belum disertakan).';
        }

        try {
            DB::transaction(function () use ($group, $correctionReason, $reasons) {
                $all = [];
                foreach ($group as $case) {
                    $locked = self::lock($case, [ReplacementStatus::WaitingAdmin]);
                    $problems = array_merge($reasons, self::eligibility($locked));
                    if ($problems !== []) {
                        $all[$case->id] = $problems;
                    }
                }
                if ($all !== []) {
                    throw new PermanentGroupFailed($all);
                }
                foreach ($group as $case) {
                    self::apply(self::lock($case, [ReplacementStatus::WaitingAdmin]), ReplacementKind::Permanent, $correctionReason);
                }
            });
        } catch (PermanentGroupFailed $e) {
            // Semua anggota gagal bersama; alasan kelompok ditampilkan pada setiap kasus.
            $failed = [];
            foreach ($group as $case) {
                $failed[] = ['case_id' => $case->id, 'reasons' => $e->byCase[$case->id] ?? ['Penggantian Tetap dibatalkan karena kasus lain dalam kelompok gagal pemeriksaan.']];
            }

            return ['approved' => [], 'failed' => $failed];
        } catch (ApiException $e) {
            return ['approved' => [], 'failed' => $group->map(fn ($c) => ['case_id' => $c->id, 'reasons' => [$e->getMessage()]])->all()];
        }

        return ['approved' => $group->pluck('id')->all(), 'failed' => []];
    }

    /**
     * Pindahkan Penugasan Sah dan beri tahu pihak terkait (AC-AD-16.6).
     */
    private static function apply(ReplacementCase $case, ReplacementKind $kind, ?string $correctionReason): void
    {
        $isCorrection = self::guardTiming($case->meeting, $correctionReason);

        $moved = MeetingTutor::query()->where('meeting_id', $case->meeting_id)->where('tutor_id', $case->original_tutor_id)->where('is_valid_assignment', true)
            ->update(['tutor_id' => $case->candidate_tutor_id]);
        if ($moved !== 1) {
            throw ApiException::conflict('Tentor asal tidak lagi menjadi penugasan sah pada Pertemuan ini.', [], 'ASSIGNMENT_CHANGED');
        }

        $case->forceFill(['status' => ReplacementStatus::Approved, 'replacement_kind' => $kind, 'decided_by' => auth()->id(), 'decided_at' => now(),
            'is_correction' => $isCorrection, 'correction_reason' => $correctionReason])->save();
        self::cancelItems($case, SubstituteItemStatus::Cancelled, false);
        Audit::record($isCorrection ? 'replacement.corrected' : 'replacement.approved', $case, ['Pelaksana' => $case->originalTutor->name],
            ['Pelaksana' => $case->candidate->name, 'Jenis' => $kind->label(), 'Pertemuan' => $case->meeting->date->toDateString()], $correctionReason);
        self::refreshLeave($case->leaveRequest);

        $when = $case->meeting->date->format('d/m/Y').' '.substr((string) $case->meeting->starts_at, 0, 5);
        self::notify($case->originalTutor, 'replacement.approved', 'Penggantian disahkan', "Pertemuan {$when} kini dilaksanakan {$case->candidate->name} ({$kind->label()}).", $case);
        self::notify($case->candidate, 'replacement.assigned', 'Anda ditugaskan sebagai pengganti', "Pertemuan {$when} ditugaskan kepada Anda ({$kind->label()}).", $case);
        Notifier::send(Recipients::admins(), new EdukomNotification('replacement.attendance_changed', 'Pelaksana Pertemuan berubah',
            "{$case->originalTutor->name} → {$case->candidate->name} pada {$when}; pengolahan presensi memakai pelaksana baru.", 'replacement_case', $case->id));
    }

    /**
     * Tetapkan pengganti langsung dengan mencatat kesediaan dan catatannya (AC-AD-16.7).
     */
    public static function assignDirect(ReplacementCase $case, Tutor $candidate, ReplacementKind $kind, string $willingnessNote, ?string $correctionReason = null): ReplacementCase
    {
        $willingnessNote = trim($willingnessNote);
        if ($willingnessNote === '') {
            throw ApiException::validation('Catatan kesediaan wajib diisi.', ['willingness_note' => ['Catat bagaimana kesediaan pengganti diperoleh.']]);
        }

        return DB::transaction(function () use ($case, $candidate, $kind, $willingnessNote, $correctionReason) {
            $locked = self::lock($case, ReplacementStatus::open());
            if ($kind === ReplacementKind::Permanent) {
                throw ApiException::validation('Penetapan langsung hanya untuk penggantian Sementara.', ['replacement_kind' => ['Gunakan pengesahan banyak kasus untuk penggantian Tetap.']]);
            }
            self::cancelItems($locked, SubstituteItemStatus::Cancelled);
            $locked->forceFill(['status' => ReplacementStatus::WaitingAdmin, 'candidate_tutor_id' => $candidate->id, 'is_direct' => true, 'willingness_note' => $willingnessNote])->save();

            $problems = self::eligibility($locked->refresh()->load(['meeting', 'candidate', 'originalTutor.user', 'leaveRequest']));
            if ($problems !== []) {
                throw ApiException::conflict('Calon tidak layak: '.implode(' ', $problems), ['candidate' => $problems], 'CANDIDATE_NOT_ELIGIBLE');
            }
            self::apply($locked, $kind, $correctionReason);
            Audit::record('replacement.assigned_directly', $locked, null, ['Pengganti' => $candidate->name], $willingnessNote);

            return $locked;
        });
    }

    /**
     * Batalkan izin yang sudah disetujui sebelum Pertemuan dimulai (AC-AD-16.9). Penugasan kembali ke tentor asal bila
     * masih aktif; bila tidak, kasus baru berpenyebab tentor nonaktif dibuat.
     */
    public static function cancelApproved(ReplacementCase $case, string $reason, ?string $correctionReason = null): ReplacementCase
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ApiException::validation('Alasan wajib diisi.', ['reason' => ['Tulis alasan pembatalan.']]);
        }

        return DB::transaction(function () use ($case, $reason, $correctionReason) {
            $case = self::lock($case, [ReplacementStatus::Approved]);
            $isCorrection = self::guardTiming($case->meeting, $correctionReason);
            $original = Tutor::query()->with(['statusChanges', 'user'])->findOrFail($case->original_tutor_id);

            if ($case->cause !== ReplacementCause::Leave) {
                throw ApiException::conflict('Hanya izin yang dapat dibatalkan.', [], 'NOT_A_LEAVE_CASE');
            }
            $moved = MeetingTutor::query()->where('meeting_id', $case->meeting_id)->where('tutor_id', $case->candidate_tutor_id)->where('is_valid_assignment', true)->first();
            $active = $original->statusOn($case->meeting->date) === TutorStatus::Active;

            // Penugasan kembali ke tentor asal; bila ia sudah Nonaktif, kasus baru dibuat agar dicarikan pengganti.
            $moved?->forceFill(['tutor_id' => $original->id])->save();

            $case->forceFill(['status' => ReplacementStatus::Cancelled, 'decision_note' => $reason, 'decided_by' => auth()->id(), 'decided_at' => now(), 'is_correction' => $isCorrection, 'correction_reason' => $correctionReason])->save();
            Audit::record('replacement.leave_cancelled', $case, ['Pelaksana' => $case->candidate?->name], ['Pelaksana' => $original->name, 'Tentor asal aktif' => $active ? 'Ya' : 'Tidak'], $reason);

            if (! $active) {
                ReplacementCase::query()->create(['meeting_id' => $case->meeting_id, 'original_tutor_id' => $original->id, 'cause' => ReplacementCause::TutorInactive,
                    'status' => ReplacementStatus::WaitingSubstitute]);
            }
            self::refreshLeave($case->leaveRequest);
            self::notify($original, 'replacement.leave_cancelled', 'Izin dibatalkan', "Izin Pertemuan {$case->meeting->date->format('d/m/Y')} dibatalkan Admin. ".($active ? 'Anda kembali bertugas.' : 'Pertemuan dicarikan pengganti karena status Anda Nonaktif.'), $case);
            self::notify($case->candidate, 'replacement.leave_cancelled', 'Penugasan pengganti dibatalkan', "Penugasan Anda pada Pertemuan {$case->meeting->date->format('d/m/Y')} dibatalkan.", $case);

            return $case;
        });
    }

    /**
     * Pengingat batas keputusan Admin (AC-AD-16.8). Dijadwalkan berkala; satu pengingat per kasus.
     */
    public static function sendDecisionReminders(): int
    {
        $sent = 0;
        $cases = ReplacementCase::query()->with(['meeting.school:id,name', 'originalTutor:id,name'])->whereNull('reminded_at')
            ->whereIn('status', array_map(fn ($s) => $s->value, ReplacementStatus::open()))->get();

        foreach ($cases as $case) {
            $deadline = self::decisionDeadline($case->meeting);
            if (now()->gte($deadline->subMinutes(self::REMINDER_WINDOW_MINUTES)) && now()->lt(self::startsAt($case->meeting))) {
                $case->forceFill(['reminded_at' => now()])->save();
                Notifier::send(Recipients::admins(), new EdukomNotification('replacement.deadline_near', 'Batas keputusan pengganti mendekat',
                    "{$case->originalTutor->name} · {$case->meeting->school->name} · {$case->meeting->date->format('d/m/Y')} {$case->meeting->timeLabel()}; putuskan sebelum {$deadline->format('H.i')}.",
                    'replacement_case', $case->id, '/admin/pengesahan-pengganti'));
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Kasus yang melewati batas keputusan Admin (untuk penanda di antrean).
     */
    public static function isOverdue(ReplacementCase $case): bool
    {
        return in_array($case->status, ReplacementStatus::open(), true) && now()->gt(self::decisionDeadline($case->meeting));
    }

    private static function cancelItems(ReplacementCase $case, SubstituteItemStatus $to, bool $onlyOpen = true): void
    {
        $case->items()->when($onlyOpen, fn ($q) => $q->whereIn('status', [SubstituteItemStatus::WaitingResponse, SubstituteItemStatus::Accepted]))->get()
            ->each(fn (SubstituteRequestItem $i) => $i->forceFill(['status' => $to])->save());
    }

    private static function refreshLeave(?LeaveRequest $leave, ?int $reasonId = null, ?string $note = null): void
    {
        if ($leave === null) {
            return;
        }
        $statuses = $leave->cases()->pluck('status');
        if ($statuses->contains(fn ($s) => in_array($s, ReplacementStatus::open(), true))) {
            return;
        }
        $new = $statuses->contains(ReplacementStatus::Approved) ? LeaveStatus::Approved
            : ($statuses->every(fn ($s) => $s === ReplacementStatus::Cancelled) ? LeaveStatus::Cancelled : LeaveStatus::Rejected);
        $leave->forceFill(['status' => $new, 'decided_by' => auth()->id(), 'decided_at' => now()]
            + ($new === LeaveStatus::Rejected ? ['rejection_reason_id' => $reasonId, 'decision_note' => $note] : []))->save();
    }

    private static function notify(?Tutor $tutor, string $event, string $title, string $message, ReplacementCase $case): void
    {
        $user = $tutor?->user;
        if ($user) {
            Notifier::send($user, new EdukomNotification($event, $title, $message, 'replacement_case', $case->id));
        }
    }
}
