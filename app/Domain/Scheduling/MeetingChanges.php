<?php

namespace App\Domain\Scheduling;

use App\Domain\Audit\Audit;
use App\Domain\Calendar\ClockTime;
use App\Domain\Calendar\SchoolCalendar;
use App\Domain\Distribution\DistributionAssignments;
use App\Domain\FollowUp\FollowUps;
use App\Domain\Notification\Notifier;
use App\Enums\MeetingCancelCategory;
use App\Enums\MeetingStatus;
use App\Enums\ScheduleCheckResult;
use App\Exceptions\ApiException;
use App\Models\Meeting;
use App\Models\MeetingReschedule;
use App\Models\Schedule;
use App\Models\Tutor;
use App\Models\User;
use App\Notifications\EdukomNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Penjadwalan ulang dan pembatalan satu Pertemuan Terbit (AD-09). Hanya Pertemuan yang dipilih yang berubah; jadwal
 * dan Pertemuan lain tidak disentuh. Pertemuan yang jam mulainya sudah lewat tidak diubah sampai presensi (TN-14) dan
 * laporan Pertemuan (TN-07) ada, karena belum dapat dipastikan belum berlangsung.
 */
class MeetingChanges
{
    /**
     * Jadwalkan ulang ke tanggal dan jam baru (AC-AD-09.1, 09.2). Pertemuan tetap yang sama (id, tentor, Penugasan
     * Sah), sehingga hitungan terhadap target tidak berubah; tanggal dan jam lama masuk riwayat. Sepuluh pemeriksaan
     * dijalankan pada tanggal dan jam baru di dalam transaksi: bila ada yang Tidak Lolos, semuanya dibatalkan (409
     * `RESCHEDULE_FAILED`). Tanggal baru harus di dalam masa pelaksanaan kesepakatan.
     */
    public static function reschedule(Meeting $meeting, string $date, string $startsAt, ?string $reason = null): Meeting
    {
        $reason = filled($reason) ? trim($reason) : null;

        return DB::transaction(function () use ($meeting, $date, $startsAt, $reason) {
            $meeting = self::lockedPublished($meeting);
            $schedule = Schedule::query()->with(['school', 'agreement'])->findOrFail($meeting->schedule_id);
            $newDate = CarbonImmutable::parse($date, config('app.timezone'))->startOfDay();
            $duration = SchoolCalendar::sessionMinutes($newDate);

            if ($duration === null) {
                throw ApiException::conflict('Durasi sesi belum dikonfigurasi Owner, jadi jam selesai belum dapat dihitung.', [], 'SESSION_DURATION_NOT_CONFIGURED');
            }

            if ($newDate->dayOfWeekIso === 7) {
                throw ApiException::validation('Hari Minggu bukan hari kerja; pilih tanggal Senin sampai Sabtu.', ['date' => ['Hari Minggu bukan hari kerja; pilih tanggal Senin sampai Sabtu.']]);
            }

            $newStart = ClockTime::toStorage($startsAt);
            $newEnd = ClockTime::toStorage(ClockTime::format(ClockTime::toMinutes($newStart) + $duration));

            if ($newDate->isSameDay($meeting->date) && ClockTime::toStorage($meeting->starts_at) === $newStart) {
                throw ApiException::validation('Tanggal dan jam baru sama dengan jadwal sekarang.', ['date' => ['Pilih tanggal atau jam yang berbeda.']]);
            }

            if ($newDate->lt($schedule->agreement->starts_on) || $newDate->gt($schedule->agreement->ends_on)) {
                throw ApiException::conflict(
                    'Tanggal baru di luar masa pelaksanaan kesepakatan ('.$schedule->agreement->starts_on->translatedFormat('j M Y').' sampai '.$schedule->agreement->ends_on->translatedFormat('j M Y').').',
                    ['date' => ['Pilih tanggal di dalam masa pelaksanaan kesepakatan.']],
                    'RESCHEDULE_FAILED',
                );
            }

            // Satu baris jadwal tidak boleh memiliki dua Pertemuan pada tanggal yang sama (kunci unik meetings_row_date).
            if ($meeting->schedule_row_id !== null && Meeting::query()
                ->where('schedule_row_id', $meeting->schedule_row_id)->whereDate('date', $newDate)->where('id', '!=', $meeting->id)->exists()) {
                throw ApiException::conflict(
                    'Kelompok ini sudah memiliki Pertemuan pada baris jadwal yang sama di tanggal tersebut. Pilih tanggal lain.',
                    ['date' => ['Sudah ada Pertemuan pada baris jadwal ini di tanggal itu.']],
                    'RESCHEDULE_FAILED',
                );
            }

            $old = ['date' => $meeting->date->toDateString(), 'starts_at' => ClockTime::toStorage($meeting->starts_at), 'ends_at' => ClockTime::toStorage($meeting->ends_at)];

            $meeting->forceFill(['date' => $newDate->toDateString(), 'starts_at' => $newStart, 'ends_at' => $newEnd])->save();

            $checks = ScheduleChecks::forSchedule($schedule, [MeetingStatus::Published], [$meeting->id])[$meeting->id] ?? [];
            $failed = collect($checks)->filter(fn (array $c) => $c['result'] === ScheduleCheckResult::Failed);

            if ($failed->isNotEmpty()) {
                // Pengecualian di dalam transaksi membatalkan perubahan tanggal dan jam di atas.
                throw ApiException::conflict(
                    'Tanggal dan jam baru tidak lolos pemeriksaan: '.$failed->pluck('messages')->flatten()->join(' '),
                    ['checks' => $failed->map(fn (array $c, string $key) => ['title' => ScheduleChecks::TITLES[$key] ?? $key, 'messages' => $c['messages']])->values()->all()],
                    'RESCHEDULE_FAILED',
                );
            }

            MeetingReschedule::query()->create([
                'meeting_id' => $meeting->id,
                'old_date' => $old['date'], 'old_starts_at' => $old['starts_at'], 'old_ends_at' => $old['ends_at'],
                'new_date' => $newDate->toDateString(), 'new_starts_at' => $newStart, 'new_ends_at' => $newEnd,
                'reason' => $reason,
                'rescheduled_by' => auth()->id(),
                'rescheduled_at' => now(),
            ]);

            FollowUps::followMeetingDate($meeting);
            DistributionAssignments::meetingChanged($meeting, 'Pertemuan dijadwalkan ulang ke '.$newDate->format('d/m/Y').' '.substr($newStart, 0, 5).'.');
            ScheduleCouriers::meetingChanged($meeting, 'Pertemuan dijadwalkan ulang ke '.$newDate->format('d/m/Y').' '.substr($newStart, 0, 5).'.');

            $meeting->load('school:id,name', 'group:id,name');
            Audit::record('meeting.rescheduled', Schedules::subject($schedule), [
                'Pertemuan' => self::label($meeting, $old['date'], $old['starts_at']),
            ], [
                'Pertemuan' => self::label($meeting, $newDate->toDateString(), $newStart),
            ], $reason);

            self::notifyTutors(
                $meeting,
                'meeting.rescheduled',
                'Pertemuan dijadwalkan ulang',
                "Pertemuan {$meeting->group?->name} di {$meeting->school->name} dipindah dari ".self::when($old['date'], $old['starts_at']).' ke '.self::when($newDate->toDateString(), $newStart).'.',
            );

            return $meeting;
        });
    }

    /**
     * Batalkan Pertemuan (AC-AD-09.3, 09.7): kategori, uraian alasan, dan hasil koordinasi dengan sekolah wajib.
     * Pertemuan Dibatalkan tidak dihitung terhadap target, tidak dapat diterbitkan kembali, dan butir Perlu Ditinjau
     * pada Pertemuan itu selesai otomatis.
     */
    public static function cancel(Meeting $meeting, MeetingCancelCategory $category, string $reason, string $coordinationResult): Meeting
    {
        $reason = trim($reason);
        $coordinationResult = trim($coordinationResult);

        $errors = array_filter([
            'reason' => $reason === '' ? ['Tulis uraian alasan pembatalan.'] : null,
            'coordination_result' => $coordinationResult === '' ? ['Tulis hasil koordinasi dengan sekolah.'] : null,
        ]);

        if ($errors !== []) {
            throw ApiException::validation('Uraian alasan dan hasil koordinasi wajib diisi.', $errors);
        }

        return DB::transaction(function () use ($meeting, $category, $reason, $coordinationResult) {
            $meeting = self::lockedPublished($meeting);
            $schedule = Schedule::query()->with('school')->findOrFail($meeting->schedule_id);

            $meeting->forceFill([
                'status' => MeetingStatus::Cancelled,
                'cancel_category' => $category,
                'cancel_reason' => $reason,
                'coordination_result' => $coordinationResult,
                'cancelled_at' => now(),
                'cancelled_by' => auth()->id(),
            ])->save();

            FollowUps::resolveForMeeting($meeting, 'Pertemuan dibatalkan.');
            DistributionAssignments::meetingChanged($meeting, 'Pertemuan dibatalkan.');
            ScheduleCouriers::meetingChanged($meeting, 'Pertemuan dibatalkan.');

            $meeting->load('school:id,name', 'group:id,name');
            Audit::record('meeting.cancelled', Schedules::subject($schedule), [
                'Pertemuan' => self::label($meeting, $meeting->date->toDateString(), ClockTime::toStorage($meeting->starts_at)),
                'status' => MeetingStatus::Published->label(),
            ], [
                'status' => MeetingStatus::Cancelled->label(),
                'kategori' => $category->label(),
                'hasil koordinasi' => $coordinationResult,
            ], $reason);

            self::notifyTutors(
                $meeting,
                'meeting.cancelled',
                'Pertemuan dibatalkan',
                "Pertemuan {$meeting->group?->name} di {$meeting->school->name} pada ".self::when($meeting->date->toDateString(), ClockTime::toStorage($meeting->starts_at))." dibatalkan ({$category->label()}).",
            );

            return $meeting;
        });
    }

    /**
     * Hanya Pertemuan Terbit yang belum dimulai. Dibatalkan tidak dapat diubah lagi (AC-AD-09.7).
     */
    private static function lockedPublished(Meeting $meeting): Meeting
    {
        $meeting = Meeting::query()->lockForUpdate()->findOrFail($meeting->id);

        if ($meeting->isCancelled()) {
            throw ApiException::conflict('Pertemuan ini sudah Dibatalkan dan tidak dapat diubah atau diterbitkan kembali.', [], 'MEETING_CANCELLED');
        }

        if ($meeting->status !== MeetingStatus::Published) {
            throw ApiException::conflict(
                'Hanya Pertemuan berstatus Terbit yang dapat dijadwalkan ulang atau dibatalkan. Status sekarang: '.$meeting->status->label().'.',
                [],
                'MEETING_NOT_PUBLISHED',
            );
        }

        if (CarbonImmutable::parse($meeting->date->toDateString().' '.$meeting->starts_at, config('app.timezone'))->lte(now())) {
            throw ApiException::conflict(
                'Pertemuan ini sudah dimulai atau lewat. Presensi dan laporan Pertemuan belum tersedia di sistem, sehingga Pertemuan yang sudah lewat tidak diubah.',
                [],
                'MEETING_PAST',
            );
        }

        return $meeting;
    }

    /**
     * Tentor yang ditugaskan pada Pertemuan itu, hanya akun aktif, tanpa data pribadi siswa (AC-AD-09.8).
     * Pemberitahuan Kurir menunggu tugas distribusi (AD-31).
     */
    private static function notifyTutors(Meeting $meeting, string $event, string $title, string $message): void
    {
        $users = User::query()
            ->whereIn('id', Tutor::query()->whereIn('id', $meeting->tutors()->select('tutor_id'))->whereNotNull('user_id')->select('user_id'))
            ->where('is_active', true)
            ->get();

        if ($users->isEmpty()) {
            return;
        }

        Notifier::send($users, new EdukomNotification(
            event: $event,
            title: $title,
            message: $message,
            subjectType: 'meeting',
            subjectId: $meeting->id,
        ));
    }

    private static function when(string $date, string $startsAt): string
    {
        return CarbonImmutable::parse($date)->locale('id')->translatedFormat('D, j M Y').' '.ClockTime::format($startsAt);
    }

    private static function label(Meeting $meeting, string $date, string $startsAt): string
    {
        return "{$meeting->group?->name}, ".self::when($date, $startsAt);
    }
}
