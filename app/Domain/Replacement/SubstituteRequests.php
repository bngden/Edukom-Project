<?php

namespace App\Domain\Replacement;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Domain\Policy\PolicyParameters;
use App\Enums\LeaveKind;
use App\Enums\MeetingStatus;
use App\Enums\ReplacementCause;
use App\Enums\ReplacementStatus;
use App\Enums\SubstituteItemStatus;
use App\Enums\TutorStatus;
use App\Exceptions\ApiException;
use App\Models\LeaveRejectionReason;
use App\Models\MeetingTutor;
use App\Models\ReplacementCase;
use App\Models\SubstituteRequest;
use App\Models\SubstituteRequestItem;
use App\Models\Tutor;
use App\Notifications\EdukomNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Penggantian karena tentor nonaktif dan Permintaan Kesediaan (AD-17). Satu permintaan ke satu calon dapat mencakup
 * banyak kasus dari tentor asal yang sama.
 */
class SubstituteRequests
{
    /**
     * Bentuk Kasus Penggantian untuk Pertemuan terbit mendatang yang pelaksananya Nonaktif pada tanggalnya (AC-AD-17.1).
     * Aman dijalankan berulang.
     */
    public static function syncInactiveCases(): int
    {
        $created = 0;
        $rows = MeetingTutor::query()->with(['tutor.statusChanges', 'meeting'])->where('is_valid_assignment', true)
            ->whereHas('meeting', fn ($m) => $m->where('status', MeetingStatus::Published)->whereDate('date', '>=', today()->toDateString()))->get();

        foreach ($rows as $row) {
            if ($row->tutor->statusOn($row->meeting->date) !== TutorStatus::Inactive) {
                continue;
            }
            $exists = ReplacementCase::query()->where('meeting_id', $row->meeting_id)->where('original_tutor_id', $row->tutor_id)
                ->whereIn('status', array_map(fn ($s) => $s->value, ReplacementStatus::open()))->exists();
            if (! $exists) {
                ReplacementCase::query()->create(['meeting_id' => $row->meeting_id, 'original_tutor_id' => $row->tutor_id, 'cause' => ReplacementCause::TutorInactive,
                    'status' => ReplacementStatus::WaitingSubstitute]);
                $created++;
            }
        }

        return $created;
    }

    /**
     * Calon yang aktif dan bebas masalah jadwal pada semua Pertemuan terpilih, diperingkat jarak terdekat ke sekolah pertama (AC-AD-17.2).
     *
     * @param  Collection<int, ReplacementCase>  $cases
     * @return Collection<int, array<string, mixed>>
     */
    public static function candidatesFor(Collection $cases): Collection
    {
        $first = $cases->first()->meeting()->with('school')->firstOrFail();
        $originalId = $cases->first()->original_tutor_id;

        return Tutor::query()->with('statusChanges')->where('id', '!=', $originalId)->orderBy('name')->get()
            ->map(function (Tutor $t) use ($cases, $first) {
                $problems = [];
                foreach ($cases as $c) {
                    if ($t->statusOn($c->meeting->date) !== TutorStatus::Active) {
                        $problems[] = "Tidak Aktif pada {$c->meeting->date->format('d/m/Y')}.";
                    }
                    array_push($problems, ...Replacements::scheduleProblems($c->meeting, $t));
                }
                $km = $t->distanceTo($first->school)?->km;

                return ['id' => $t->id, 'name' => $t->name, 'distance_km' => $km === null ? null : (float) $km, 'eligible' => $problems === [], 'problems' => array_values(array_unique($problems))];
            })
            ->filter(fn (array $c) => $c['eligible'])
            ->sortBy([fn ($a, $b) => ($a['distance_km'] ?? 9999) <=> ($b['distance_km'] ?? 9999), ['name', 'asc']])
            ->values()->map(fn (array $c, int $i) => $c + ['rank' => $i + 1]);
    }

    /**
     * Kirim satu permintaan kesediaan untuk satu atau beberapa kasus tentor asal yang sama (AC-AD-17.3).
     *
     * @param  list<int>  $caseIds
     */
    public static function send(Tutor $candidate, array $caseIds, bool $allowPending = false): SubstituteRequest
    {
        return DB::transaction(function () use ($candidate, $caseIds, $allowPending) {
            $cases = ReplacementCase::query()->with(['meeting', 'originalTutor'])->lockForUpdate()->whereIn('id', $caseIds)->get();
            if ($cases->count() !== count(array_unique($caseIds))) {
                throw ApiException::validation('Ada kasus yang tidak ditemukan.', ['case_ids' => ['Kasus tidak ditemukan.']]);
            }
            if ($cases->pluck('original_tutor_id')->unique()->count() !== 1) {
                throw ApiException::validation('Kasus harus berasal dari tentor asal yang sama.', ['case_ids' => ['Pilih kasus dari satu tentor asal.']]);
            }
            foreach ($cases as $c) {
                $allowed = [ReplacementStatus::WaitingSubstitute, ReplacementStatus::NeedsFollowUp, ReplacementStatus::Escalated];
                if ($allowPending) {
                    $allowed[] = ReplacementStatus::WaitingConfirmation; // izin mendesak: beberapa calon sekaligus (AC-TN-11.4)
                }
                if (! in_array($c->status, $allowed, true)) {
                    throw ApiException::conflict("Kasus #{$c->id} berstatus {$c->status->label()} dan tidak dapat dikirimi permintaan.", [], 'CASE_STATE_CONFLICT');
                }
            }
            if (! self::candidatesFor($cases)->contains('id', $candidate->id)) {
                throw ApiException::conflict('Calon tidak aktif atau bentrok jadwal pada salah satu Pertemuan.', ['candidate_tutor_id' => ['Calon tidak layak.']], 'CANDIDATE_NOT_ELIGIBLE');
            }

            $urgent = $cases->contains('is_urgent', true);
            $hours = (int) (app(PolicyParameters::class)->getOrNull('substitute_response_hours')[$urgent ? LeaveKind::Urgent->value : LeaveKind::Planned->value] ?? ($urgent ? 1 : 24));
            $request = SubstituteRequest::query()->create(['candidate_tutor_id' => $candidate->id, 'original_tutor_id' => $cases->first()->original_tutor_id,
                'status' => 'waiting_response', 'expires_at' => now()->addHours($hours), 'created_by' => auth()->id()]);

            foreach ($cases as $c) {
                SubstituteRequestItem::query()->create(['substitute_request_id' => $request->id, 'replacement_case_id' => $c->id]);
                $c->forceFill(['status' => ReplacementStatus::WaitingConfirmation])->save();
            }
            Audit::record('substitute_request.sent', $request, null, ['Calon' => $candidate->name, 'Tentor asal' => $cases->first()->originalTutor->name, 'Pertemuan' => $cases->count()]);
            if ($candidate->user) {
                Notifier::send($candidate->user, new EdukomNotification('substitute_request.received', 'Permintaan kesediaan menggantikan',
                    "Anda diminta menggantikan {$cases->first()->originalTutor->name} pada {$cases->count()} Pertemuan. Jawab sebelum {$request->expires_at->format('d/m H.i')}.", 'substitute_request', $request->id));
            }

            return $request;
        });
    }

    /**
     * Jawaban calon per Pertemuan (dipakai modul Tentor, TN-10). Diterima = siap disahkan di AD-16; ditolak = dicarikan lagi (AC-AD-17.4).
     */
    public static function respond(SubstituteRequestItem $item, bool $accept, ?int $reasonId = null, ?string $note = null): SubstituteRequestItem
    {
        return DB::transaction(function () use ($item, $accept, $reasonId, $note) {
            $item = SubstituteRequestItem::query()->with(['request.candidate', 'replacementCase'])->lockForUpdate()->findOrFail($item->id);
            if ($item->status !== SubstituteItemStatus::WaitingResponse || $item->request->expires_at->isPast()) {
                throw ApiException::conflict('Permintaan sudah tidak dapat dijawab.', [], 'REQUEST_CLOSED');
            }
            if (! $accept && ($reasonId === null || ! LeaveRejectionReason::query()->where('is_active', true)->whereKey($reasonId)->exists())) {
                throw ApiException::validation('Alasan penolakan wajib dipilih dari daftar baku.', ['rejection_reason_id' => ['Pilih alasan.']]);
            }
            $case = $item->replacementCase;
            $item->forceFill(['status' => $accept ? SubstituteItemStatus::Accepted : SubstituteItemStatus::Declined, 'rejection_reason_id' => $accept ? null : $reasonId,
                'note' => $note, 'responded_at' => now()])->save();
            if ($accept) {
                $case->forceFill(['status' => ReplacementStatus::WaitingAdmin, 'candidate_tutor_id' => $item->request->candidate_tutor_id, 'is_direct' => false])->save();
                self::cancelOtherWaiting($item); // calon pertama yang menerima dipakai (AC-TN-11.4)
            } elseif (! self::hasOtherWaiting($item)) {
                $case->forceFill(['status' => ReplacementStatus::NeedsFollowUp, 'candidate_tutor_id' => null])->save();
            }
            self::closeIfDone($item->request);

            return $item;
        });
    }

    /**
     * Permintaan melewati batas respons: item kedaluwarsa dan kasus kembali dicarikan calon lain (AC-AD-17.4).
     */
    public static function expireOverdue(): int
    {
        $count = 0;
        $requests = SubstituteRequest::query()->where('status', 'waiting_response')->where('expires_at', '<=', now())->get();
        foreach ($requests as $request) {
            DB::transaction(function () use ($request, &$count) {
                $items = $request->items()->where('status', SubstituteItemStatus::WaitingResponse)->with('replacementCase')->get();
                foreach ($items as $i) {
                    $i->forceFill(['status' => SubstituteItemStatus::Expired])->save();
                    if (! self::hasOtherWaiting($i)) {
                        $i->replacementCase->forceFill(['status' => ReplacementStatus::NeedsFollowUp, 'candidate_tutor_id' => null])->save();
                    }
                    $count++;
                }
                self::closeIfDone($request);
            });
        }

        return $count;
    }

    /**
     * Admin membatalkan permintaan yang masih menunggu; kasusnya kembali dicarikan calon.
     */
    public static function cancel(SubstituteRequest $request): SubstituteRequest
    {
        return DB::transaction(function () use ($request) {
            $request = SubstituteRequest::query()->lockForUpdate()->findOrFail($request->id);
            if ($request->status !== 'waiting_response') {
                throw ApiException::conflict('Permintaan sudah tidak menunggu respons.', [], 'REQUEST_CLOSED');
            }
            foreach ($request->items()->where('status', SubstituteItemStatus::WaitingResponse)->with('replacementCase')->get() as $i) {
                $i->forceFill(['status' => SubstituteItemStatus::Cancelled])->save();
                $i->replacementCase->forceFill(['status' => ReplacementStatus::WaitingSubstitute, 'candidate_tutor_id' => null])->save();
            }
            self::closeIfDone($request);
            Audit::record('substitute_request.cancelled', $request);

            return $request->refresh();
        });
    }

    private static function hasOtherWaiting(SubstituteRequestItem $item): bool
    {
        return SubstituteRequestItem::query()->where('replacement_case_id', $item->replacement_case_id)->where('id', '!=', $item->id)
            ->where('status', SubstituteItemStatus::WaitingResponse)->whereHas('request', fn ($r) => $r->where('expires_at', '>', now()))->exists();
    }

    /** Permintaan lain atas kasus yang sama dibatalkan saat satu calon menerima; calonnya diberi tahu. */
    private static function cancelOtherWaiting(SubstituteRequestItem $item): void
    {
        $others = SubstituteRequestItem::query()->with('request.candidate.user')->where('replacement_case_id', $item->replacement_case_id)->where('id', '!=', $item->id)
            ->where('status', SubstituteItemStatus::WaitingResponse)->get();
        foreach ($others as $o) {
            $o->forceFill(['status' => SubstituteItemStatus::Cancelled])->save();
            self::closeIfDone($o->request);
            if ($o->request->candidate?->user) {
                Notifier::send($o->request->candidate->user, new EdukomNotification('substitute_request.cancelled', 'Permintaan dibatalkan', 'Pertemuan yang diminta sudah dijawab calon lain; permintaan kepada Anda dibatalkan.', 'substitute_request', $o->request->id));
            }
        }
    }

    private static function closeIfDone(SubstituteRequest $request): void
    {
        $statuses = $request->items()->pluck('status');
        if ($statuses->contains(SubstituteItemStatus::WaitingResponse)) {
            return;
        }
        $answered = $statuses->contains(fn ($s) => in_array($s, [SubstituteItemStatus::Accepted, SubstituteItemStatus::Declined], true));
        $final = $answered ? 'answered' : ($statuses->contains(SubstituteItemStatus::Expired) ? 'expired' : 'cancelled');
        $request->forceFill(['status' => $final, 'responded_at' => $answered ? now() : null])->save();
    }
}
