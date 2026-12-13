<?php

namespace App\Domain\Tutor;

use App\Domain\Audit\Audit;
use App\Domain\Calendar\ClockTime;
use App\Domain\FollowUp\FollowUps;
use App\Enums\AvailabilityStatus;
use App\Enums\FollowUpCause;
use App\Exceptions\ApiException;
use App\Models\Meeting;
use App\Models\Tutor;
use App\Models\TutorAvailability;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Ketersediaan waktu mengajar tentor (TN-01). Ketersediaan baru menggantikan yang lama hanya pada hari dan tanggal
 * yang beririsan; baris lama tetap tersimpan sebagai riwayat dan sisa tanggal di luar irisan dilanjutkan sebagai baris baru.
 * Perubahan tidak mengubah jadwal terbit; Pertemuan Terbit yang kini di luar ketersediaan ditandai Perlu Ditinjau.
 */
class TutorAvailabilities
{
    /**
     * Simpan dan Konfirmasi satu batch.
     *
     * @param  list<array{weekday: int, starts_at: string, ends_at: string, valid_from: string, valid_until: string, note?: string|null}>  $items
     * @return Collection<int, TutorAvailability> baris aktif baru
     */
    public static function confirm(Tutor $tutor, User $by, array $items): Collection
    {
        $items = self::validate($items);

        return DB::transaction(function () use ($tutor, $by, $items) {
            $now = now();
            $created = collect();

            foreach ($items as $item) {
                self::supersedeOverlap($tutor, $item, $now);

                $created->push(TutorAvailability::query()->create([
                    'tutor_id' => $tutor->id, 'weekday' => $item['weekday'], 'starts_at' => ClockTime::toStorage($item['starts_at']), 'ends_at' => ClockTime::toStorage($item['ends_at']),
                    'valid_from' => $item['valid_from'], 'valid_until' => $item['valid_until'], 'note' => filled($item['note'] ?? null) ? trim($item['note']) : null,
                    'confirmed_at' => $now, 'created_by' => $by->id,
                ]));
            }

            Audit::record('tutor.availability_confirmed', $tutor, null, ['Baris' => $created->count(), 'Hari' => $created->pluck('weekday')->unique()->sort()->map(fn ($d) => self::dayName($d))->join(', ')]);

            self::flagPublishedMeetings($tutor);

            return $created;
        });
    }

    /** @param list<array<string, mixed>> $items @return list<array<string, mixed>> */
    private static function validate(array $items): array
    {
        $errors = [];

        foreach ($items as $i => $it) {
            $weekday = (int) ($it['weekday'] ?? 0);

            if ($weekday < 1 || $weekday > 6) {
                $errors["items.{$i}.weekday"] = ['Hari harus Senin sampai Sabtu.'];
            }
            if (! ClockTime::isValid($it['starts_at'] ?? null) || ! ClockTime::isValid($it['ends_at'] ?? null)) {
                $errors["items.{$i}.starts_at"] = ['Jam tidak valid.'];
            } elseif (ClockTime::toMinutes($it['ends_at']) <= ClockTime::toMinutes($it['starts_at'])) {
                $errors["items.{$i}.ends_at"] = ['Jam selesai harus setelah jam mulai.'];
            }
            if (($it['valid_until'] ?? '') < ($it['valid_from'] ?? '')) {
                $errors["items.{$i}.valid_until"] = ['Tanggal akhir tidak boleh mendahului tanggal mulai.'];
            }
        }

        // Dua baris dalam satu batch tidak boleh saling beririsan pada hari dan tanggal yang sama.
        foreach ($items as $i => $a) {
            foreach ($items as $j => $b) {
                if ($j > $i && (int) $a['weekday'] === (int) $b['weekday'] && $a['valid_from'] <= $b['valid_until'] && $b['valid_from'] <= $a['valid_until']) {
                    $errors["items.{$j}.weekday"] = ['Hari dan tanggal beririsan dengan baris lain pada pengajuan ini.'];
                }
            }
        }

        if ($errors !== []) {
            throw ApiException::validation('Ketersediaan tidak valid.', $errors);
        }

        return array_values($items);
    }

    /**
     * Tandai baris aktif yang beririsan sebagai tergantikan; sisa tanggal di luar irisan dilanjutkan sebagai baris baru.
     *
     * @param  array<string, mixed>  $item
     */
    private static function supersedeOverlap(Tutor $tutor, array $item, CarbonInterface $now): void
    {
        $old = TutorAvailability::query()->where('tutor_id', $tutor->id)->where('weekday', $item['weekday'])->whereNull('superseded_at')
            ->whereDate('valid_from', '<=', $item['valid_until'])->whereDate('valid_until', '>=', $item['valid_from'])->lockForUpdate()->get();

        foreach ($old as $row) {
            $row->forceFill(['superseded_at' => $now])->save();

            $keep = [];
            if ($row->valid_from->lt(Carbon::parse($item['valid_from']))) {
                $keep[] = ['valid_from' => $row->valid_from->toDateString(), 'valid_until' => Carbon::parse($item['valid_from'])->subDay()->toDateString()];
            }
            if ($row->valid_until->gt(Carbon::parse($item['valid_until']))) {
                $keep[] = ['valid_from' => Carbon::parse($item['valid_until'])->addDay()->toDateString(), 'valid_until' => $row->valid_until->toDateString()];
            }

            foreach ($keep as $range) {
                TutorAvailability::query()->create($range + $row->only(['tutor_id', 'weekday', 'starts_at', 'ends_at', 'note', 'confirmed_at', 'created_by']));
            }
        }
    }

    /** Baris yang berlaku sekarang (belum tergantikan), terurut hari lalu tanggal. @return Collection<int, TutorAvailability> */
    public static function active(Tutor $tutor): Collection
    {
        return TutorAvailability::query()->where('tutor_id', $tutor->id)->whereNull('superseded_at')->orderBy('weekday')->orderBy('valid_from')->orderBy('starts_at')->get();
    }

    /** Seluruh riwayat termasuk yang tergantikan, terbaru dulu. @return Collection<int, TutorAvailability> */
    public static function history(Tutor $tutor): Collection
    {
        return TutorAvailability::query()->where('tutor_id', $tutor->id)->orderByDesc('confirmed_at')->orderByDesc('id')->limit(200)->get();
    }

    /**
     * Tersedia bila ada baris aktif untuk hari + tanggal itu yang mencakup seluruh jam; Tidak Tersedia bila baris ada
     * tetapi tidak mencakup; Belum Mengisi bila tentor belum menyatakan apa pun untuk hari + tanggal itu.
     */
    public static function statusFor(Tutor $tutor, CarbonInterface $date, int $startMinutes, int $endMinutes): AvailabilityStatus
    {
        $rows = TutorAvailability::query()->where('tutor_id', $tutor->id)->whereNull('superseded_at')
            ->where('weekday', $date->dayOfWeekIso)->whereDate('valid_from', '<=', $date->toDateString())->whereDate('valid_until', '>=', $date->toDateString())->get();

        if ($rows->isEmpty()) {
            return AvailabilityStatus::NotFilled;
        }

        return $rows->contains(fn (TutorAvailability $r) => ClockTime::within($startMinutes, $endMinutes, ClockTime::toMinutes((string) $r->starts_at), ClockTime::toMinutes((string) $r->ends_at)))
            ? AvailabilityStatus::Available : AvailabilityStatus::Unavailable;
    }

    public static function statusForMeeting(Tutor $tutor, Meeting $meeting): AvailabilityStatus
    {
        return self::statusFor($tutor, $meeting->date, $meeting->startMinutes(), $meeting->endMinutes());
    }

    /** Pertemuan Terbit tentor yang kini di luar ketersediaan → Perlu Ditinjau untuk Admin (AC-TN-01.4); jadwal tidak berubah. */
    private static function flagPublishedMeetings(Tutor $tutor): void
    {
        FollowUps::reviewMeetings(
            Meeting::query()->whereHas('tutors', fn ($q) => $q->where('tutor_id', $tutor->id)->where('is_valid_assignment', true)),
            FollowUpCause::TutorAvailability,
            ['type' => 'tutor', 'id' => $tutor->id, 'label' => 'Ketersediaan '.$tutor->name],
        );
    }

    public static function dayName(int $weekday): string
    {
        return [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'][$weekday] ?? (string) $weekday;
    }
}
