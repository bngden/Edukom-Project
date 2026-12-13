<?php

namespace App\Domain\Attendance;

use App\Domain\Audit\Audit;
use App\Domain\Payroll\PeriodGuard;
use App\Domain\Payroll\PeriodRecap;
use App\Domain\Policy\PolicyParameters;
use App\Domain\Replacement\Replacements;
use App\Enums\AttendanceStatus;
use App\Enums\MeetingStatus;
use App\Enums\ReplacementStatus;
use App\Exceptions\ApiException;
use App\Models\Attendance;
use App\Models\Meeting;
use App\Models\MeetingReport;
use App\Models\MeetingTutor;
use App\Models\ReplacementCase;
use Illuminate\Support\Facades\DB;

/**
 * Validasi presensi per sesi (AD-22). Hanya status dan catatan yang berubah; jam dan lokasi presensi tidak pernah disentuh.
 */
class AttendanceValidation
{
    /**
     * Presensi yang memenuhi syarat pengesahan otomatis: lengkap (masuk + pulang atau jam pulang koreksi), sesuai jadwal,
     * terlambat masih dalam toleransi, bukan tentor pengganti, dan tidak bertentangan dengan izin (AC-AD-22.2).
     */
    public static function isAutoEligible(Attendance $a): bool
    {
        if ($a->status !== AttendanceStatus::Pending || $a->check_in_at === null || ($a->check_out_at === null && $a->corrected_check_out_at === null)) {
            return false;
        }
        $flags = Attendances::flags($a);
        if (array_intersect($flags, ['late_over_tolerance', 'off_schedule', 'substitute', 'missing_checkout', 'offline']) !== []) {
            return false;
        }

        return ! ReplacementCase::query()->where('meeting_id', $a->meeting_id)->where('original_tutor_id', $a->tutor_id)
            ->whereIn('status', [ReplacementStatus::Approved, ...ReplacementStatus::open()])->exists();
    }

    /**
     * Sahkan otomatis seluruh presensi yang memenuhi syarat; dapat dibatasi penyaring (AC-AD-22.7). Terlambat melebihi
     * toleransi diberi status Perlu Klarifikasi. Mengembalikan jumlah per hasil.
     *
     * @param  array{date?: ?string, to?: ?string, school_id?: ?int, tutor_id?: ?int}  $filters
     * @return array{validated: int, needs_clarification: int}
     */
    public static function run(array $filters = []): array
    {
        $out = ['validated' => 0, 'needs_clarification' => 0];
        $q = $filters === [] ? Attendance::query()->with('meeting')->where('status', AttendanceStatus::Pending) : Attendances::query($filters)->where('attendances.status', AttendanceStatus::Pending->value);
        foreach ($q->get() as $a) {
            DB::transaction(function () use ($a, &$out) {
                $a = Attendance::query()->with('meeting')->lockForUpdate()->find($a->id);
                if ($a === null || $a->status !== AttendanceStatus::Pending || PeriodGuard::isLocked($a->meeting->date)) {
                    return;
                }
                if (self::isAutoEligible($a)) {
                    $a->forceFill(['status' => AttendanceStatus::Valid, 'decided_via' => 'auto', 'decided_at' => now(), 'status_note' => 'Disahkan otomatis.'])->save();
                    Audit::record('attendance.auto_validated', $a, null, ['Status' => 'Sah']);
                    $out['validated']++;
                } elseif ($a->check_in_at !== null && in_array('late_over_tolerance', Attendances::flags($a), true)) {
                    $a->forceFill(['status' => AttendanceStatus::NeedsClarification])->save();
                    $out['needs_clarification']++;
                }
            });
        }

        return $out;
    }

    /**
     * Sesi Terbit yang sudah lewat tanpa presensi dan tanpa izin ditandai Tidak Hadir, tanpa sanksi atau potongan (AC-AD-22.5).
     * Dijalankan setelah `absent_marking_time` pada hari Pertemuan atau sesudahnya.
     */
    public static function markAbsent(): int
    {
        $time = (string) (app(PolicyParameters::class)->getOrNull('absent_marking_time') ?? '23:59');
        $n = 0;
        $meetings = Meeting::query()->where('status', MeetingStatus::Published)->whereDate('date', '<=', today()->toDateString())->get();
        foreach ($meetings as $m) {
            if (now()->lt($m->date->toImmutable()->setTimeFromTimeString($time)) || PeriodGuard::isLocked($m->date)) {
                continue;
            }
            foreach (MeetingTutor::query()->where('meeting_id', $m->id)->where('is_valid_assignment', true)->get() as $mt) {
                $hasLeave = ReplacementCase::query()->where('meeting_id', $m->id)->where('original_tutor_id', $mt->tutor_id)->whereIn('status', [...ReplacementStatus::open(), ReplacementStatus::Approved])->exists();
                if ($hasLeave || Attendance::query()->where('meeting_id', $m->id)->where('tutor_id', $mt->tutor_id)->exists()) {
                    continue;
                }
                $a = Attendance::query()->create(['meeting_id' => $m->id, 'tutor_id' => $mt->tutor_id, 'status' => AttendanceStatus::Absent, 'decided_via' => 'auto', 'decided_at' => now(), 'status_note' => 'Tidak ada presensi dan tidak ada izin.']);
                Audit::record('attendance.marked_absent', $a, null, ['Status' => 'Tidak Hadir']);
                $n++;
            }
        }

        return $n;
    }

    /**
     * Keputusan Admin: Sah atau Tidak Sah dengan catatan wajib (AC-AD-22.3, 22.4, 22.6). Hanya status dan catatan berubah.
     * `expectedStatus` mencegah dua pengguna menimpa keputusan yang sama (AC-AD-22.7).
     */
    public static function decide(Attendance $attendance, string $decision, string $note, ?string $expectedStatus = null): Attendance
    {
        $note = trim($note);
        $errors = array_filter([
            'decision' => in_array($decision, ['valid', 'invalid'], true) ? null : ['Pilih Sah atau Tidak Sah.'],
            'note' => $note === '' ? ['Catatan wajib diisi.'] : null,
        ]);
        if ($errors !== []) {
            throw ApiException::validation('Keputusan tidak lengkap.', $errors);
        }

        return DB::transaction(function () use ($attendance, $decision, $note, $expectedStatus) {
            $a = Attendance::query()->with('meeting')->lockForUpdate()->findOrFail($attendance->id);
            if ($expectedStatus !== null && $a->status->value !== $expectedStatus) {
                throw ApiException::conflict('Presensi sudah diputuskan pengguna lain ('.$a->status->label().'). Muat ulang halaman.', [], 'ATTENDANCE_STATE_CONFLICT');
            }
            if ($a->status === AttendanceStatus::NeedsClarification && blank($a->late_reason)) {
                throw ApiException::conflict('Menunggu alasan keterlambatan dari tentor.', [], 'CLARIFICATION_PENDING');
            }
            PeriodRecap::assertEditable($a->meeting->date);
            $before = $a->status;
            $a->forceFill(['status' => AttendanceStatus::from($decision), 'status_note' => $note, 'decided_via' => 'admin', 'decided_by' => auth()->id(), 'decided_at' => now()])->save();
            Audit::record('attendance.decided', $a, ['status' => $before->label()], ['status' => $a->status->label()], $note);

            return $a;
        });
    }

    /**
     * Pembanding laporan Pertemuan terbaru untuk sesi yang sama (AC-AD-22.1).
     *
     * @return array{status: string, submitted_at: string}|null
     */
    public static function reportFor(Attendance $a): ?array
    {
        $r = MeetingReport::query()->where('meeting_id', $a->meeting_id)->where('tutor_id', $a->tutor_id)->orderByDesc('version')->first();

        return $r === null ? null : ['status' => $r->status->value, 'submitted_at' => $r->submitted_at->format('H:i')];
    }

    public static function scheduledStart(Attendance $a): string
    {
        return Replacements::startsAt($a->meeting)->format('H:i');
    }
}
