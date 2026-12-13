<?php

namespace App\Domain\Attendance;

use App\Domain\Policy\PolicyParameters;
use App\Domain\Replacement\Replacements;
use App\Enums\ReplacementStatus;
use App\Models\Attendance;
use App\Models\AttendanceAttempt;
use App\Models\ReplacementCase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Presensi harian (AD-20). Presensi dibuat modul Tentor (TN-14); sisi Admin hanya membaca.
 */
class Attendances
{
    public const FLAGS = ['late' => 'Terlambat', 'late_over_tolerance' => 'Terlambat Melebihi Toleransi', 'missing_checkout' => 'Belum Presensi Pulang', 'off_schedule' => 'Tidak Sesuai Jadwal', 'substitute' => 'Tentor Pengganti', 'corrected' => 'Dikoreksi'];

    /**
     * Daftar presensi pada rentang tanggal Pertemuan (AC-AD-20.1). Tanpa tanggal = hari ini.
     *
     * @param  array{date?: ?string, to?: ?string, school_id?: ?int, tutor_id?: ?int, status?: ?string}  $filters
     * @return Builder<Attendance>
     */
    public static function query(array $filters = []): Builder
    {
        $from = $filters['date'] ?? today()->toDateString();
        $to = $filters['to'] ?? $from;

        return Attendance::query()->select('attendances.*')->join('meetings', 'meetings.id', '=', 'attendances.meeting_id')
            ->with(['meeting.school:id,name', 'meeting.group:id,name', 'meeting.program:id,name', 'tutor:id,name'])
            ->whereDate('meetings.date', '>=', $from)->whereDate('meetings.date', '<=', $to)
            ->when(filled($filters['school_id'] ?? null), fn (Builder $q) => $q->where('meetings.school_id', $filters['school_id']))
            ->when(filled($filters['tutor_id'] ?? null), fn (Builder $q) => $q->where('attendances.tutor_id', $filters['tutor_id']))
            ->when(filled($filters['status'] ?? null), fn (Builder $q) => $q->where('attendances.status', $filters['status']))
            ->orderBy('meetings.date')->orderBy('meetings.starts_at')->orderBy('attendances.id');
    }

    /**
     * Daftar presensi lengkap dengan penanda; penyaring penanda diterapkan setelah penanda dihitung.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public static function rows(array $filters = []): Collection
    {
        return self::query($filters)->get()->map(function (Attendance $a) {
            $m = $a->meeting;

            return ['id' => $a->id, 'date' => $m->date->toDateString(), 'session' => $m->timeLabel(), 'school' => $m->school->name, 'program' => $m->program->name, 'group' => $m->group->name,
                'tutor_id' => $a->tutor_id, 'tutor' => $a->tutor->name, 'check_in_at' => $a->check_in_at?->format('H:i'), 'check_out_at' => $a->check_out_at?->format('H:i'),
                'status' => $a->status->value, 'status_label' => $a->status->label(), 'flags' => self::flags($a)];
        })->when(filled($filters['flag'] ?? null), fn (Collection $c) => $c->filter(fn (array $r) => in_array($filters['flag'], $r['flags'], true)))->values();
    }

    /**
     * Penanda hasil hitung (AC-AD-20.2). `late` bila masuk setelah jam mulai; melewati toleransi diberi penanda tersendiri;
     * `missing_checkout` bila jam selesai sesi lewat tanpa presensi pulang.
     *
     * @return list<string>
     */
    public static function flags(Attendance $a): array
    {
        $a->loadMissing('meeting');
        $m = $a->meeting;
        $start = Replacements::startsAt($m);
        $end = $m->date->toImmutable()->setTimeFromTimeString((string) $m->ends_at);
        $tolerance = (int) (app(PolicyParameters::class)->getOrNull('late_tolerance_minutes') ?? 30);
        $flags = [];

        if ($a->check_in_at !== null && $a->check_in_at->gt($start)) {
            $flags[] = $a->check_in_at->gt($start->addMinutes($tolerance)) ? 'late_over_tolerance' : 'late';
        }
        if ($a->check_in_at !== null && $a->check_out_at === null && $a->corrected_check_out_at === null && now()->gt($end)) {
            $flags[] = 'missing_checkout';
        }
        if ($a->corrected) {
            $flags[] = 'corrected';
        }
        if ($a->off_schedule) {
            $flags[] = 'off_schedule';
        }
        if ($a->check_in_offline || $a->check_out_offline) {
            $flags[] = 'offline';
        }
        if (ReplacementCase::query()->where('meeting_id', $a->meeting_id)->where('status', ReplacementStatus::Approved)->where('candidate_tutor_id', $a->tutor_id)->exists()) {
            $flags[] = 'substitute';
        }

        return $flags;
    }

    /**
     * Catatan percobaan presensi satu sesi, termasuk yang ditolak beserta alasannya (AC-AD-20.3).
     *
     * @return Collection<int, AttendanceAttempt>
     */
    public static function attempts(Attendance $a): Collection
    {
        return self::attemptsFor($a->meeting_id, $a->tutor_id);
    }

    /**
     * @return Collection<int, AttendanceAttempt>
     */
    public static function attemptsFor(int $meetingId, int $tutorId): Collection
    {
        return AttendanceAttempt::query()->where('meeting_id', $meetingId)->where('tutor_id', $tutorId)->orderBy('attempted_at')->orderBy('id')->get();
    }
}
