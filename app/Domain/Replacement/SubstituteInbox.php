<?php

namespace App\Domain\Replacement;

use App\Domain\Honorarium\HonorRates;
use App\Enums\ReplacementStatus;
use App\Enums\SubstituteItemStatus;
use App\Exceptions\ApiException;
use App\Models\SubstituteRequestItem;
use App\Models\Tutor;

/**
 * Kotak permintaan menjadi pengganti bagi calon (TN-12): terima/tolak per Pertemuan, batalkan sebelum disahkan.
 */
class SubstituteInbox
{
    /** @return list<array<string, mixed>> */
    public static function list(Tutor $tutor): array
    {
        return SubstituteRequestItem::query()->with(['request.candidate', 'replacementCase.meeting.school', 'replacementCase.meeting.group', 'replacementCase.originalTutor:id,name'])
            ->whereHas('request', fn ($r) => $r->where('candidate_tutor_id', $tutor->id))->orderByDesc('id')->limit(100)->get()
            ->map(fn ($i) => self::resource($i, $tutor))->all();
    }

    public static function own(Tutor $tutor, int|string $id): SubstituteRequestItem
    {
        return SubstituteRequestItem::query()->whereKey($id)->whereHas('request', fn ($r) => $r->where('candidate_tutor_id', $tutor->id))->firstOrFail();
    }

    /** @return array<string, mixed> */
    public static function resource(SubstituteRequestItem $i, Tutor $tutor): array
    {
        $i->loadMissing(['request', 'replacementCase.meeting.school', 'replacementCase.meeting.group', 'replacementCase.originalTutor:id,name']);
        $case = $i->replacementCase;
        $m = $case->meeting;
        $km = $tutor->distanceTo($m->school)?->km;
        $waiting = $i->status === SubstituteItemStatus::WaitingResponse;
        $expired = $waiting && $i->request->expires_at->isPast();

        return ['id' => $i->id, 'status' => $expired ? 'expired' : $i->status->value, 'status_label' => $expired ? SubstituteItemStatus::Expired->label() : $i->status->label(),
            'school' => $m->school->name, 'group' => $m->group?->name, 'date' => $m->date->toDateString(), 'time' => substr((string) $m->starts_at, 0, 5).'–'.substr((string) $m->ends_at, 0, 5),
            'original_tutor' => $case->originalTutor->name, 'is_urgent' => (bool) $case->is_urgent, 'expires_at' => $i->request->expires_at->toIso8601String(),
            'transport_estimate' => $km === null ? null : HonorRates::transportAmountFor($km, $m->date),
            'can_respond' => $waiting && ! $expired,
            'can_withdraw' => $i->status === SubstituteItemStatus::Accepted && $case->status === ReplacementStatus::WaitingAdmin,
            'approved' => $case->status === ReplacementStatus::Approved && $case->candidate_tutor_id === $tutor->id];
    }

    public static function respond(SubstituteRequestItem $item, bool $accept, ?int $reasonId, ?string $note): SubstituteRequestItem
    {
        if ($accept) {
            self::assertNoAcceptedConflict($item->loadMissing(['request', 'replacementCase.meeting']));
        }
        $item = SubstituteRequests::respond($item, $accept, $reasonId, $note);
        if ($accept) {
            SubstituteRequests::declineConflicting($item->refresh()->load(['request', 'replacementCase.meeting']));
        }

        return $item->refresh();
    }

    public static function withdraw(SubstituteRequestItem $item): SubstituteRequestItem
    {
        return SubstituteRequests::withdrawAccepted($item);
    }

    /** Tolak penerimaan baru bila calon sudah menerima Pertemuan lain yang bentrok (AC-TN-12.3). */
    public static function assertNoAcceptedConflict(SubstituteRequestItem $item): void
    {
        $m = $item->replacementCase->meeting;
        $candidateId = $item->request->candidate_tutor_id;
        $clash = SubstituteRequestItem::query()->with('replacementCase.meeting')->where('id', '!=', $item->id)->where('status', SubstituteItemStatus::Accepted)
            ->whereHas('request', fn ($r) => $r->where('candidate_tutor_id', $candidateId))->whereHas('replacementCase', fn ($c) => $c->where('status', ReplacementStatus::WaitingAdmin->value))->get()
            ->contains(fn ($o) => $o->replacementCase->meeting->date->toDateString() === $m->date->toDateString() && $o->replacementCase->meeting->startMinutes() < $m->endMinutes() && $m->startMinutes() < $o->replacementCase->meeting->endMinutes());
        if ($clash) {
            throw ApiException::conflict('Anda sudah menerima Pertemuan lain pada waktu yang bentrok.', [], 'ACCEPTED_CONFLICT');
        }
    }
}
