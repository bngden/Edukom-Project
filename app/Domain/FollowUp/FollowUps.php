<?php

namespace App\Domain\FollowUp;

use App\Domain\Audit\Audit;
use App\Domain\Policy\PolicyParameters;
use App\Domain\Scheduling\ScheduleChecks;
use App\Enums\FollowUpCause;
use App\Enums\FollowUpStatus;
use App\Enums\FollowUpType;
use App\Enums\MeetingStatus;
use App\Enums\ScheduleCheckResult;
use App\Exceptions\ApiException;
use App\Models\FollowUp;
use App\Models\Meeting;
use App\Models\Schedule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Daftar Tindak Lanjut Admin (AD-15). Modul lain memanggil reviewMeetings() di dalam transaksi perubahannya; daftar
 * hanya mencatat penanda dan tidak pernah mengubah jadwal atau data asal (AC-AD-15.5).
 *
 * "Laporan belum dikirim" (AC-AD-15.6) = Pertemuan Terbit yang tanggalnya belum lewat, sampai modul laporan (TN-07) ada.
 */
class FollowUps
{
    /** Batas Pertemuan yang diperiksa per perubahan, agar satu perubahan tidak membaca tanpa batas. */
    private const MAX_MEETINGS = 2000;

    /**
     * Beri penanda Perlu Ditinjau pada Pertemuan Terbit yang terdampak. Penyebab dengan pemeriksaan jadwal
     * (FollowUpCause::checkKey) diperiksa ulang: Tidak Lolos → penanda dibuka/diperbarui, lolos → penanda yang masih
     * Terbuka selesai otomatis (AC-AD-15.4, 15.7). Penyebab tanpa pemeriksaan selalu ditandai dengan $reason.
     *
     * @param  Builder<Meeting>  $meetings
     * @param  array{type: string, id: int|null, label: string}  $source  data yang berubah
     * @return int jumlah Pertemuan yang ditandai
     */
    public static function reviewMeetings(Builder $meetings, FollowUpCause $cause, array $source, ?string $reason = null): int
    {
        $list = (clone $meetings)
            ->where('status', MeetingStatus::Published)
            ->whereDate('date', '>=', today())
            ->whereNotNull('schedule_id')
            ->orderBy('date')
            ->limit(self::MAX_MEETINGS)
            ->get(['id', 'schedule_id', 'school_id', 'learning_group_id', 'date']);

        $key = $cause->checkKey();

        if ($key === null) {
            $list->each(fn (Meeting $m) => self::open($m, $cause, (string) $reason, $source));

            return $list->count();
        }

        $flagged = 0;
        $title = preg_replace('/^\d+\.\s*/', '', ScheduleChecks::TITLES[$key]);

        foreach ($list->groupBy('schedule_id') as $scheduleId => $items) {
            $schedule = Schedule::query()->find($scheduleId);
            $results = $schedule === null ? [] : ScheduleChecks::forSchedule($schedule, [MeetingStatus::Published], $items->pluck('id')->all());

            foreach ($items as $meeting) {
                $check = $results[$meeting->id][$key] ?? null;

                if ($check !== null && $check['result'] === ScheduleCheckResult::Failed) {
                    self::open($meeting, $cause, implode(' ', $check['messages']), $source);
                    $flagged++;
                } else {
                    self::resolveAutomatically(self::meetingKey($meeting->id, $cause), "Pemeriksaan \"{$title}\" lolos kembali.");
                }
            }
        }

        return $flagged;
    }

    /**
     * Pertemuan Terbit belum Siap dalam jendela peringatan kesiapan (AC-AD-10.2): satu butir per Pertemuan.
     */
    public static function flagReadiness(Meeting $meeting, string $reason): void
    {
        self::open($meeting, FollowUpCause::Readiness, $reason, ['type' => 'readiness', 'id' => $meeting->id, 'label' => 'Kesiapan operasional']);
    }

    /**
     * Selesaikan otomatis butir kesiapan yang Terbuka selain $keepMeetingIds (atau hanya untuk $onlyMeetingId).
     *
     * @param  list<int>  $keepMeetingIds
     */
    public static function resolveReadinessExcept(array $keepMeetingIds, ?int $onlyMeetingId, string $note): void
    {
        FollowUp::query()->where('cause', FollowUpCause::Readiness)->where('status', FollowUpStatus::Open)
            ->when($onlyMeetingId !== null, fn (Builder $q) => $q->where('meeting_id', $onlyMeetingId))
            ->whereNotIn('meeting_id', $keepMeetingIds)
            ->update([
                'status' => FollowUpStatus::Resolved, 'open_key' => null, 'resolved_at' => now(), 'resolved_by' => null,
                'resolved_automatically' => true, 'resolution_note' => $note, 'updated_at' => now(),
            ]);
    }

    /**
     * Pemeriksaan jumlah laptop Belum Diperiksa saat penyusunan selesai (AC-AD-07.7): satu butir per jadwal.
     */
    public static function openLaptopCheck(Schedule $schedule, int $uncheckedMeetings): void
    {
        $item = FollowUp::query()->firstOrNew(['open_key' => self::laptopKey($schedule)]);

        if (! $item->exists) {
            $item->fill([
                'type' => FollowUpType::LaptopUnchecked,
                'cause' => FollowUpCause::Laptop,
                'status' => FollowUpStatus::Open,
                'school_id' => $schedule->school_id,
                'schedule_id' => $schedule->id,
                'raised_at' => now(),
            ]);
        }

        $item->fill([
            'meeting_date' => $schedule->meetings()->whereDate('date', '>=', today())->min('date'),
            'reason' => "Jumlah laptop pada {$uncheckedMeetings} Pertemuan Belum Diperiksa karena data laptop belum dicatat.",
            'source_type' => 'schedule',
            'source_id' => $schedule->id,
            'source_label' => 'Jadwal '.$schedule->periodLabel(),
        ])->save();
    }

    public static function resolveLaptopCheck(Schedule $schedule, string $note): void
    {
        self::resolveAutomatically(self::laptopKey($schedule), $note);
    }

    /**
     * Pertemuan dibatalkan (AD-09): seluruh butir yang masih Terbuka pada Pertemuan itu selesai otomatis.
     */
    public static function resolveForMeeting(Meeting $meeting, string $note): void
    {
        FollowUp::query()->where('meeting_id', $meeting->id)->where('status', FollowUpStatus::Open)->update([
            'status' => FollowUpStatus::Resolved,
            'open_key' => null,
            'resolved_at' => now(),
            'resolved_by' => null,
            'resolved_automatically' => true,
            'resolution_note' => $note,
            'updated_at' => now(),
        ]);
    }

    /**
     * Pertemuan dijadwalkan ulang (AD-09): butir yang masih Terbuka mengikuti tanggal Pertemuan yang baru agar urutan
     * mendesak tetap benar. Butir tidak dibuka atau diselesaikan, karena sepuluh pemeriksaan sudah dijalankan.
     */
    public static function followMeetingDate(Meeting $meeting): void
    {
        FollowUp::query()->where('meeting_id', $meeting->id)->where('status', FollowUpStatus::Open)
            ->update(['meeting_date' => $meeting->date->toDateString(), 'updated_at' => now()]);
    }

    /**
     * Tandai selesai oleh Admin dengan catatan wajib (AC-AD-15.4). Butir tetap tersimpan sebagai riwayat.
     */
    public static function resolve(FollowUp $item, string $note): FollowUp
    {
        $note = trim($note);

        if ($note === '') {
            throw ApiException::validation('Catatan penyelesaian wajib diisi.', ['note' => ['Tulis tindakan yang sudah dilakukan.']]);
        }

        return DB::transaction(function () use ($item, $note) {
            $item = FollowUp::query()->lockForUpdate()->findOrFail($item->id);

            if (! $item->isOpen()) {
                throw ApiException::conflict('Butir ini sudah Selesai.', [], 'FOLLOW_UP_RESOLVED');
            }

            $item->forceFill([
                'status' => FollowUpStatus::Resolved,
                'open_key' => null,
                'resolved_at' => now(),
                'resolved_by' => auth()->id(),
                'resolved_automatically' => false,
                'resolution_note' => $note,
            ])->save();

            Audit::record('follow_up.resolved', $item, ['status' => FollowUpStatus::Open->label()], ['status' => FollowUpStatus::Resolved->label()], $note);

            return $item;
        });
    }

    /**
     * Daftar tersaring: mendesak dulu, lalu tanggal Pertemuan terdekat, lalu yang terbaru timbul (AC-AD-15.2, 15.3).
     *
     * @param  array{status?: string|null, type?: string|null, school_id?: int|string|null, date_from?: string|null, date_to?: string|null}  $filters
     * @return Builder<FollowUp>
     */
    public static function query(array $filters): Builder
    {
        $status = $filters['status'] ?? 'open';
        $days = self::urgentDays();

        return FollowUp::query()
            ->when($status !== 'all', fn (Builder $q) => $q->where('status', $status === 'resolved' ? FollowUpStatus::Resolved : FollowUpStatus::Open))
            ->when(filled($filters['type'] ?? null), fn (Builder $q) => $q->where('type', $filters['type']))
            ->when(filled($filters['school_id'] ?? null), fn (Builder $q) => $q->where('school_id', $filters['school_id']))
            ->when(filled($filters['date_from'] ?? null), fn (Builder $q) => $q->whereDate('meeting_date', '>=', $filters['date_from']))
            ->when(filled($filters['date_to'] ?? null), fn (Builder $q) => $q->whereDate('meeting_date', '<=', $filters['date_to']))
            ->when($days !== null, fn (Builder $q) => $q->orderByRaw(
                'CASE WHEN status = ? AND type = ? AND meeting_date <= ? THEN 0 ELSE 1 END',
                [FollowUpStatus::Open->value, FollowUpType::MeetingReview->value, today()->addDays($days)->toDateString()],
            ))
            ->orderByRaw('meeting_date IS NULL')
            ->orderBy('meeting_date')
            ->orderByDesc('raised_at')
            ->orderByDesc('id');
    }

    public static function urgentDays(): ?int
    {
        $value = app(PolicyParameters::class)->getOrNull('follow_up_urgent_days');

        return $value === null ? null : (int) $value;
    }

    /**
     * @param  array{type: string, id: int|null, label: string}  $source
     */
    private static function open(Meeting $meeting, FollowUpCause $cause, string $reason, array $source): void
    {
        $item = FollowUp::query()->firstOrNew(['open_key' => self::meetingKey($meeting->id, $cause)]);

        if (! $item->exists) {
            $item->fill([
                'type' => FollowUpType::MeetingReview,
                'cause' => $cause,
                'status' => FollowUpStatus::Open,
                'school_id' => $meeting->school_id,
                'schedule_id' => $meeting->schedule_id,
                'meeting_id' => $meeting->id,
                'learning_group_id' => $meeting->learning_group_id,
                'meeting_date' => $meeting->date,
                'raised_at' => now(),
            ]);
        }

        $item->fill([
            'reason' => $reason,
            'source_type' => $source['type'],
            'source_id' => $source['id'],
            'source_label' => mb_substr($source['label'], 0, 255),
        ])->save();
    }

    private static function resolveAutomatically(string $openKey, string $note): void
    {
        FollowUp::query()->where('open_key', $openKey)->update([
            'status' => FollowUpStatus::Resolved,
            'open_key' => null,
            'resolved_at' => now(),
            'resolved_by' => null,
            'resolved_automatically' => true,
            'resolution_note' => $note,
            'updated_at' => now(),
        ]);
    }

    /**
     * Buka atau perbarui butir bersumber data (bukan Pertemuan tunggal): satu butir Terbuka per $key.
     *
     * @param  array<string, mixed>  $attributes  type, cause, reason, school_id, schedule_id, meeting_id, learning_group_id, meeting_date, source_type, source_id, source_label
     */
    public static function raise(string $key, array $attributes): void
    {
        $item = FollowUp::query()->firstOrNew(['open_key' => $key]);

        if (! $item->exists) {
            $item->fill(['status' => FollowUpStatus::Open, 'raised_at' => now()]);
        }

        $item->fill($attributes)->save();
    }

    /**
     * Selesaikan otomatis butir Terbuka berawalan $prefix yang kuncinya tidak lagi dibutuhkan.
     *
     * @param  list<string>  $keep
     */
    public static function settle(string $prefix, array $keep, string $note): int
    {
        $count = 0;

        foreach (FollowUp::query()->where('open_key', 'like', $prefix.'%')->whereNotIn('open_key', $keep)->pluck('open_key') as $key) {
            self::resolveAutomatically($key, $note);
            $count++;
        }

        return $count;
    }

    private static function meetingKey(int $meetingId, FollowUpCause $cause): string
    {
        return "meeting_review:{$meetingId}:{$cause->value}";
    }

    private static function laptopKey(Schedule $schedule): string
    {
        return "laptop_unchecked:{$schedule->id}";
    }
}
