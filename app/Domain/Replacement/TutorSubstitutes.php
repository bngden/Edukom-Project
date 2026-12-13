<?php

namespace App\Domain\Replacement;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Domain\Notification\Recipients;
use App\Enums\LeaveKind;
use App\Enums\LeaveStatus;
use App\Enums\ReplacementStatus;
use App\Enums\SubstituteItemStatus;
use App\Exceptions\ApiException;
use App\Models\LeaveRequest;
use App\Models\ReplacementCase;
use App\Models\SubstituteRequestItem;
use App\Models\Tutor;
use App\Notifications\EdukomNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pemilihan calon pengganti oleh Tentor yang izin (TN-11). Memakai `Replacements` dan `SubstituteRequests`; Tentor tidak memutuskan,
 * pengesahan tetap oleh Admin. Respons tidak memuat alamat atau koordinat calon.
 */
class TutorSubstitutes
{
    private const OPEN = [ReplacementStatus::WaitingSubstitute, ReplacementStatus::WaitingConfirmation, ReplacementStatus::NeedsFollowUp, ReplacementStatus::Escalated];

    /** @return Collection<int, ReplacementCase> */
    public static function cases(LeaveRequest $leave): Collection
    {
        return $leave->cases()->with('meeting.school:id,name')->whereIn('status', array_map(fn ($s) => $s->value, self::OPEN))->get();
    }

    /**
     * Calon yang aktif dan tidak bentrok pada semua Pertemuan izin ini. Jeda antarsekolah kurang ditampilkan sebagai peringatan
     * dan calonnya tidak dapat dipilih. Urutan: dapat dipilih, ketersediaan, jarak, nama (AC-TN-11.1–11.3).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function candidates(LeaveRequest $leave): Collection
    {
        $cases = self::cases($leave);
        if ($cases->isEmpty()) {
            return collect();
        }
        $selectable = SubstituteRequests::candidatesFor($cases)->pluck('id')->all();
        $asked = SubstituteRequestItem::query()->whereIn('replacement_case_id', $cases->pluck('id'))->where('status', SubstituteItemStatus::WaitingResponse)->with('request')->get()->pluck('request.candidate_tutor_id')->all();
        $first = $cases->first();
        $merged = [];
        foreach (Replacements::candidates($first) as $c) {
            $merged[$c['id']] = $c;
        }
        foreach ($cases->slice(1) as $case) {
            foreach (Replacements::candidates($case) as $c) {
                $merged[$c['id']]['problems'] = array_merge($merged[$c['id']]['problems'] ?? [], $c['problems']);
            }
        }

        return collect($merged)->map(function (array $c) use ($selectable, $asked) {
            $problems = array_values(array_unique($c['problems']));
            $warnings = array_values(array_filter($problems, fn ($p) => str_starts_with($p, 'Jeda')));

            return ['id' => $c['id'], 'name' => $c['name'], 'availability' => $c['availability'], 'availability_rank' => $c['availability_rank'], 'distance_km' => $c['distance_km'],
                'warnings' => $warnings, 'selectable' => in_array($c['id'], $selectable, true) && ! in_array($c['id'], $asked, true), 'already_requested' => in_array($c['id'], $asked, true),
                'hard' => count($problems) > count($warnings)];
        })->filter(fn ($c) => ! $c['hard'])->sortBy([['selectable', 'desc'], ['availability_rank', 'asc'], fn ($a, $b) => ($a['distance_km'] ?? 9999) <=> ($b['distance_km'] ?? 9999), ['name', 'asc']])
            ->values()->map(fn ($c, $i) => collect($c)->except(['hard', 'availability_rank'])->all() + ['rank' => $i + 1]);
    }

    /** Permintaan yang sudah dikirim untuk izin ini. @return list<array<string, mixed>> */
    public static function requests(LeaveRequest $leave): array
    {
        return SubstituteRequestItem::query()->with(['request.candidate:id,name', 'replacementCase.meeting'])->whereIn('replacement_case_id', $leave->cases()->pluck('id'))->orderBy('id')->get()
            ->map(fn ($i) => ['candidate' => $i->request->candidate->name, 'date' => $i->replacementCase->meeting->date->toDateString(), 'status' => $i->status->value, 'status_label' => $i->status->label(), 'expires_at' => $i->request->expires_at->toIso8601String()])->all();
    }

    /**
     * Kirim permintaan kepada satu calon. Izin terencana: satu calon pada satu waktu; mendesak: beberapa calon sekaligus (AC-TN-11.4).
     */
    public static function send(LeaveRequest $leave, Tutor $candidate): array
    {
        $leave->loadMissing('tutor');
        if ($leave->status !== LeaveStatus::Pending) {
            throw ApiException::conflict('Pengajuan izin sudah diputuskan atau ditarik.', [], 'LEAVE_NOT_PENDING');
        }
        $cases = self::cases($leave);
        if ($cases->isEmpty()) {
            throw ApiException::conflict('Tidak ada Pertemuan yang masih membutuhkan pengganti.', [], 'CASE_STATE_CONFLICT');
        }
        $urgent = $leave->kind === LeaveKind::Urgent;
        $waiting = SubstituteRequestItem::query()->whereIn('replacement_case_id', $cases->pluck('id'))->where('status', SubstituteItemStatus::WaitingResponse)->whereHas('request', fn ($r) => $r->where('expires_at', '>', now()))->exists();
        if (! $urgent && $waiting) {
            throw ApiException::conflict('Izin terencana hanya dapat meminta satu calon pada satu waktu. Tunggu jawabannya atau batalkan dahulu.', [], 'REQUEST_PENDING');
        }
        if ($waiting && SubstituteRequestItem::query()->whereIn('replacement_case_id', $cases->pluck('id'))->where('status', SubstituteItemStatus::WaitingResponse)->whereHas('request', fn ($r) => $r->where('candidate_tutor_id', $candidate->id))->exists()) {
            throw ApiException::conflict('Calon ini sudah diminta dan belum menjawab.', [], 'CANDIDATE_ALREADY_REQUESTED');
        }
        if ($cases->first()->original_tutor_id !== $leave->tutor_id) {
            throw ApiException::conflict('Kasus tidak sesuai.', [], 'CASE_STATE_CONFLICT');
        }
        $request = SubstituteRequests::send($candidate, $cases->pluck('id')->all(), $urgent);

        return ['id' => $request->id, 'candidate' => $candidate->name, 'expires_at' => $request->expires_at->toIso8601String(), 'cases' => $cases->count()];
    }

    /** Tentor menandai tidak ada pengganti: kasus menjadi Perlu Tindak Lanjut dan Admin diberi tahu (AC-TN-11.5). */
    public static function markNoSubstitute(LeaveRequest $leave, ?string $note): LeaveRequest
    {
        return DB::transaction(function () use ($leave, $note) {
            $leave = LeaveRequest::query()->with('tutor')->lockForUpdate()->findOrFail($leave->id);
            if ($leave->status !== LeaveStatus::Pending) {
                throw ApiException::conflict('Pengajuan izin sudah diputuskan atau ditarik.', [], 'LEAVE_NOT_PENDING');
            }
            $cases = self::cases($leave);
            if ($cases->isEmpty()) {
                throw ApiException::conflict('Tidak ada Pertemuan yang masih membutuhkan pengganti.', [], 'CASE_STATE_CONFLICT');
            }
            foreach ($cases as $c) {
                foreach ($c->items()->where('status', SubstituteItemStatus::WaitingResponse)->with('request')->get() as $i) {
                    $i->forceFill(['status' => SubstituteItemStatus::Cancelled])->save();
                    $i->request->forceFill(['status' => 'cancelled'])->save();
                }
                $c->forceFill(['status' => ReplacementStatus::NeedsFollowUp, 'candidate_tutor_id' => null])->save();
            }
            Audit::record('leave.no_substitute_marked', $leave, null, ['Tentor' => $leave->tutor->name, 'Pertemuan' => $cases->count()], $note);
            Notifier::send(Recipients::admins(), new EdukomNotification('replacement.no_substitute', 'Tentor menandai tanpa pengganti', "{$leave->tutor->name} menandai {$cases->count()} Pertemuan tanpa pengganti.".($note ? " Catatan: {$note}" : ''), 'leave_request', $leave->id, '/admin/pengesahan-pengganti'));

            return $leave;
        });
    }
}
