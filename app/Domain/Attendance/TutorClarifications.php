<?php

namespace App\Domain\Attendance;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Domain\Notification\Recipients;
use App\Domain\Payroll\PeriodRecap;
use App\Domain\Policy\PolicyParameters;
use App\Enums\AttendanceStatus;
use App\Exceptions\ApiException;
use App\Models\Attendance;
use App\Models\Tutor;
use App\Notifications\EdukomNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Klarifikasi sesi berstatus Perlu Klarifikasi (TN-15.3): tentor mengisi alasan sebelum periode ditutup.
 */
class TutorClarifications
{
    /** Batas pengisian = cut-off penggajian pada hari terakhir bulan Pertemuan. */
    public static function cutoff(Attendance $a): CarbonImmutable
    {
        $time = (string) (app(PolicyParameters::class)->getOrNull('payroll_cutoff_time') ?? '23:59');

        return $a->meeting->date->toImmutable()->endOfMonth()->startOfDay()->setTimeFromTimeString($time);
    }

    /** @return Collection<int, Attendance> */
    public static function pending(Tutor $tutor): Collection
    {
        return Attendance::query()->with('meeting.school:id,name')->where('tutor_id', $tutor->id)->where('status', AttendanceStatus::NeedsClarification->value)
            ->whereNull('late_reason')->get()->sortBy(fn ($a) => $a->meeting->date)->values();
    }

    /** @return array<string, mixed> */
    public static function resource(Attendance $a): array
    {
        return ['attendance_id' => $a->id, 'meeting_id' => $a->meeting_id, 'date' => $a->meeting->date->toDateString(), 'school' => $a->meeting->school->name,
            'check_in_at' => $a->check_in_at?->toIso8601String(), 'cutoff_at' => self::cutoff($a)->toIso8601String(), 'locked' => self::locked($a)];
    }

    private static function locked(Attendance $a): bool
    {
        try {
            PeriodRecap::assertEditable($a->meeting->date);

            return false;
        } catch (ApiException) {
            return true;
        }
    }

    public static function submit(Attendance $a, string $reason): Attendance
    {
        if ($a->status !== AttendanceStatus::NeedsClarification) {
            throw ApiException::conflict('Sesi ini tidak sedang meminta klarifikasi.', [], 'CLARIFICATION_NOT_REQUESTED');
        }
        if (trim($reason) === '') {
            throw ApiException::validation('Alasan wajib diisi.', ['reason' => ['Tulis alasan keterlambatan atau kendala sesi.']]);
        }
        PeriodRecap::assertEditable($a->meeting->date);
        $a->forceFill(['late_reason' => trim($reason)])->save();
        Audit::record('attendance.clarified', $a, null, ['Sesi' => $a->meeting->date->format('d/m/Y')], trim($reason));
        Notifier::send(Recipients::admins(), new EdukomNotification('attendance.clarified', 'Klarifikasi sesi diisi', "{$a->tutor->name} mengisi alasan sesi {$a->meeting->date->format('d/m/Y')}.", 'attendance', $a->id));

        return $a;
    }

    /** Pengingat sekali per sesi, N hari sebelum cut-off (AC-TN-15.4). */
    public static function sendReminders(): int
    {
        $days = (int) (app(PolicyParameters::class)->getOrNull('clarification_reminder_days_before_cutoff') ?? 3);
        $sent = 0;
        $rows = Attendance::query()->with('meeting.school:id,name', 'tutor.user')->where('status', AttendanceStatus::NeedsClarification->value)
            ->whereNull('late_reason')->whereNull('clarification_reminded_at')->limit(1000)->get();

        foreach ($rows as $a) {
            $cutoff = self::cutoff($a);
            if (now()->gt($cutoff) || now()->lt($cutoff->subDays($days)) || $a->tutor->user === null) {
                continue;
            }
            $a->forceFill(['clarification_reminded_at' => now()])->save();
            Notifier::send($a->tutor->user, new EdukomNotification('attendance.clarification_needed', 'Sesi perlu klarifikasi', 'Sesi '.$a->meeting->date->format('d/m/Y').' di '.$a->meeting->school->name.' perlu alasan sebelum '.$cutoff->format('d/m/Y H:i').'.', 'attendance', $a->id));
            $sent++;
        }

        return $sent;
    }
}
