<?php

namespace App\Domain\Attendance;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Domain\Policy\PolicyParameters;
use App\Domain\Replacement\Replacements;
use App\Domain\Scheduling\ScheduleChecks;
use App\Enums\AttendanceStatus;
use App\Enums\MeetingStatus;
use App\Enums\ScheduleCheckResult;
use App\Exceptions\ApiException;
use App\Models\Attendance;
use App\Models\AttendanceAttempt;
use App\Models\Meeting;
use App\Models\Tutor;
use App\Notifications\EdukomNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Presensi masuk dan pulang oleh Tentor (TN-14). Waktu resmi = jam server. Satu pengecualian: presensi dari antrean
 * offline memakai jam HP bila selisihnya dengan jam server masuk akal (<= OFFLINE_MAX_SKEW_MINUTES); presensi itu
 * ditandai `offline` dan tidak disahkan otomatis, sehingga Admin yang memverifikasi.
 * Setiap percobaan (diterima atau ditolak) dicatat; lokasi hanya dibaca saat tombol ditekan.
 */
class AttendanceCheckIns
{
    public const OFFLINE_MAX_SKEW_MINUTES = 120;

    /** Selisih yang masih dianggap jaringan biasa, bukan antrean offline. */
    private const ONLINE_GRACE_SECONDS = 120;

    /** @return Builder<Meeting> Pertemuan yang boleh dipresensi tentor ini (Terbit atau Batal; Penugasan Sah). */
    private static function owned(Tutor $tutor): Builder
    {
        return Meeting::query()->whereIn('status', [MeetingStatus::Published, MeetingStatus::Cancelled])
            ->whereHas('tutors', fn ($q) => $q->where('tutor_id', $tutor->id)->where('is_valid_assignment', true));
    }

    public static function find(Tutor $tutor, int|string $id): Meeting
    {
        return self::owned($tutor)->with(['school', 'group:id,name', 'program:id,name', 'schedule'])->whereKey($id)->firstOrFail();
    }

    /**
     * Sesi hari ini beserta keadaan presensinya (AC-TN-14.1).
     *
     * @return list<array<string, mixed>>
     */
    public static function today(Tutor $tutor): array
    {
        $meetings = self::owned($tutor)->with(['school:id,name', 'group:id,name', 'program:id,name'])->whereDate('date', today()->toDateString())->orderBy('starts_at')->get();
        $att = Attendance::query()->where('tutor_id', $tutor->id)->whereIn('meeting_id', $meetings->pluck('id'))->get()->keyBy('meeting_id');

        return $meetings->map(fn (Meeting $m) => self::describe($m, $att->get($m->id)))->values()->all();
    }

    /** @return array<string, mixed> */
    public static function describe(Meeting $m, ?Attendance $a): array
    {
        $flags = $a === null ? [] : Attendances::flags($a);
        $canIn = $m->status === MeetingStatus::Published && ($a?->check_in_at === null) && now()->betweenIncluded(self::openFrom($m), Replacements::startsAt($m)->setTimeFromTimeString((string) $m->ends_at));
        $canOut = $m->status === MeetingStatus::Published && $a?->check_in_at !== null && $a->check_out_at === null && now()->gte(self::checkoutFrom($m));

        return [
            'meeting_id' => $m->id, 'date' => $m->date->toDateString(), 'starts_at' => substr((string) $m->starts_at, 0, 5), 'ends_at' => substr((string) $m->ends_at, 0, 5),
            'school' => $m->school->name, 'group' => $m->group->label(), 'program' => $m->program->name, 'cancelled' => $m->status === MeetingStatus::Cancelled,
            'check_in_at' => $a?->check_in_at?->toIso8601String(), 'check_out_at' => $a?->check_out_at?->toIso8601String(),
            'status' => $a?->status->value, 'status_label' => $a?->status->label() ?? 'Belum presensi', 'flags' => $flags,
            'late_minutes' => $a?->check_in_at !== null ? max(0, (int) Replacements::startsAt($m)->diffInMinutes($a->check_in_at, false)) : null,
            'can_check_in' => $canIn, 'can_check_out' => $canOut,
            'check_in_opens_at' => self::openFrom($m)->format('H:i'), 'check_out_opens_at' => self::checkoutFrom($m)->format('H:i'),
        ];
    }

    private static function param(string $key, int $default): int
    {
        return (int) (app(PolicyParameters::class)->getOrNull($key) ?? $default);
    }

    private static function openFrom(Meeting $m): CarbonImmutable
    {
        return Replacements::startsAt($m)->subMinutes(self::param('checkin_open_minutes_before_start', 15));
    }

    private static function checkoutFrom(Meeting $m): CarbonImmutable
    {
        return $m->date->toImmutable()->setTimeFromTimeString((string) $m->ends_at)->subMinutes(self::param('checkout_open_minutes_before_end', 15));
    }

    /**
     * Waktu efektif presensi. Jam HP hanya dipakai bila antrean offline dan selisihnya masuk akal.
     *
     * @return array{0: CarbonImmutable, 1: bool}
     */
    private static function effectiveTime(?string $clientAt): array
    {
        $now = CarbonImmutable::now();

        if ($clientAt === null) {
            return [$now, false];
        }

        try {
            $client = CarbonImmutable::parse($clientAt);
        } catch (\Throwable) {
            return [$now, false];
        }

        $delay = $client->diffInSeconds($now, false); // positif: dikirim setelah ditekan

        if ($delay < -60 || $delay > self::OFFLINE_MAX_SKEW_MINUTES * 60) {
            return [$now, false];
        }

        return $delay > self::ONLINE_GRACE_SECONDS ? [$client, true] : [$now, false];
    }

    /** @param  array{lat: float|int|string, lng: float|int|string, accuracy: int|float|string, client_at?: string|null}  $fix */
    public static function checkIn(Meeting $meeting, Tutor $tutor, array $fix): array
    {
        return self::act('in', $meeting, $tutor, $fix);
    }

    /** @param  array{lat: float|int|string, lng: float|int|string, accuracy: int|float|string, client_at?: string|null}  $fix */
    public static function checkOut(Meeting $meeting, Tutor $tutor, array $fix): array
    {
        return self::act('out', $meeting, $tutor, $fix);
    }

    /**
     * Pulang dari sesi sebelumnya sekaligus masuk sesi berikutnya di sekolah dan hari yang sama (AC-TN-14.3).
     *
     * @param  array{lat: float|int|string, lng: float|int|string, accuracy: int|float|string, client_at?: string|null}  $fix
     * @return array{check_out: array<string, mixed>, check_in: array<string, mixed>}
     */
    public static function checkOutAndIn(Meeting $from, Meeting $to, Tutor $tutor, array $fix): array
    {
        if ($from->school_id !== $to->school_id || ! $from->date->isSameDay($to->date) || $to->startMinutes() < $from->startMinutes()) {
            throw ApiException::validation('Dua sesi harus di sekolah dan hari yang sama, berurutan.', ['to_meeting_id' => ['Sesi berikutnya harus di sekolah dan hari yang sama dan setelah sesi sebelumnya.']]);
        }

        $out = self::act('out', $from, $tutor, $fix);

        return ['check_out' => $out, 'check_in' => self::act('in', $to, $tutor, $fix)];
    }

    /** @return array<string, mixed> */
    private static function act(string $type, Meeting $meeting, Tutor $tutor, array $fix): array
    {
        [$at, $offline] = self::effectiveTime($fix['client_at'] ?? null);
        $accuracy = (int) round((float) $fix['accuracy']);
        $distance = self::distance($meeting, (float) $fix['lat'], (float) $fix['lng']);
        $existing = Attendance::query()->where('meeting_id', $meeting->id)->where('tutor_id', $tutor->id)->first();

        $reject = self::firstProblem($type, $meeting, $existing, $at, $accuracy, $distance);

        if ($reject !== null) {
            self::logAttempt($type, $meeting, $tutor, $at, $offline, $fix, $accuracy, $distance, false, $reject[1]);

            throw ApiException::conflict($reject[1], ['distance_meters' => $distance, 'accuracy_meters' => $accuracy, 'radius_meters' => (int) $meeting->school->geofence_radius_m], $reject[0]);
        }

        return DB::transaction(function () use ($type, $meeting, $tutor, $at, $offline, $fix, $accuracy, $distance) {
            $a = Attendance::query()->where('meeting_id', $meeting->id)->where('tutor_id', $tutor->id)->lockForUpdate()->first()
                ?? new Attendance(['meeting_id' => $meeting->id, 'tutor_id' => $tutor->id, 'status' => AttendanceStatus::Pending, 'off_schedule' => false]);

            if ($type === 'in') {
                if ($a->check_in_at !== null) {
                    throw ApiException::conflict('Presensi masuk sudah tercatat pada sesi ini.', [], 'DUPLICATE_CHECK_IN');
                }
                $a->fill(['check_in_at' => $at, 'check_in_lat' => $fix['lat'], 'check_in_lng' => $fix['lng'], 'check_in_offline' => $offline]);
                $a->save();

                // Terlambat melebihi toleransi tetap tercatat dan perlu klarifikasi (AC-TN-14.4).
                if (in_array('late_over_tolerance', Attendances::flags($a), true)) {
                    $a->forceFill(['status' => AttendanceStatus::NeedsClarification])->save();
                }
            } else {
                if ($a->check_out_at !== null) {
                    throw ApiException::conflict('Presensi pulang sudah tercatat pada sesi ini.', [], 'DUPLICATE_CHECK_OUT');
                }
                $a->fill(['check_out_at' => $at, 'check_out_lat' => $fix['lat'], 'check_out_lng' => $fix['lng'], 'check_out_offline' => $offline])->save();
            }

            self::logAttempt($type, $meeting, $tutor, $at, $offline, $fix, $accuracy, $distance, true, null);
            Audit::record($type === 'in' ? 'attendance.checked_in' : 'attendance.checked_out', $a, null, ['Sesi' => $meeting->id, 'Jarak (m)' => $distance, 'Offline' => $offline ? 'Ya' : 'Tidak']);

            return self::describe($meeting->fresh(['school:id,name', 'group:id,name', 'program:id,name']), $a->fresh()) + ['distance_meters' => $distance, 'offline' => $offline];
        });
    }

    /** @return array{0: string, 1: string}|null kode + pesan penolakan pertama */
    private static function firstProblem(string $type, Meeting $m, ?Attendance $a, CarbonImmutable $at, int $accuracy, ?int $distance): ?array
    {
        if ($m->status === MeetingStatus::Cancelled) {
            return ['MEETING_CANCELLED', 'Sesi ini dibatalkan, sehingga tidak dapat dipresensi.'];
        }
        if (! $m->date->isSameDay($at)) {
            return ['NOT_TODAY', 'Presensi hanya dapat dilakukan pada hari sesi.'];
        }
        if ($m->schedule !== null && (ScheduleChecks::forSchedule($m->schedule, [MeetingStatus::Published], [$m->id])[$m->id]['calendar']['result'] ?? null) === ScheduleCheckResult::Failed) {
            return ['NON_EFFECTIVE_DAY', 'Sesi ini jatuh pada hari libur atau tanggal tidak efektif.'];
        }
        if ($type === 'in' && $a?->check_in_at !== null) {
            return ['DUPLICATE_CHECK_IN', 'Presensi masuk sudah tercatat pada sesi ini.'];
        }
        if ($type === 'out' && $a?->check_in_at === null) {
            return ['CHECK_IN_REQUIRED', 'Presensi pulang hanya dapat dilakukan setelah presensi masuk.'];
        }
        if ($type === 'out' && $a->check_out_at !== null) {
            return ['DUPLICATE_CHECK_OUT', 'Presensi pulang sudah tercatat pada sesi ini.'];
        }

        $end = $m->date->toImmutable()->setTimeFromTimeString((string) $m->ends_at);
        if ($type === 'in' && ($at->lt(self::openFrom($m)) || $at->gt($end))) {
            return ['OUTSIDE_TIME_WINDOW', 'Presensi masuk dibuka mulai '.self::openFrom($m)->format('H:i').' sampai jam selesai sesi.'];
        }
        if ($type === 'out' && $at->lt(self::checkoutFrom($m))) {
            return ['OUTSIDE_TIME_WINDOW', 'Presensi pulang dibuka mulai '.self::checkoutFrom($m)->format('H:i').'.'];
        }

        $max = self::param('max_location_accuracy_meters', 50);
        if ($accuracy > $max) {
            return ['LOCATION_ACCURACY', "Ketelitian lokasi {$accuracy} m melebihi batas {$max} m. Pindah ke tempat terbuka lalu coba lagi."];
        }
        if ($distance === null) {
            return ['SCHOOL_LOCATION_MISSING', 'Titik lokasi sekolah belum diatur. Hubungi Admin.'];
        }
        if ($distance > (int) $m->school->geofence_radius_m) {
            return ['OUTSIDE_GEOFENCE', "Anda {$distance} m dari sekolah; batas area {$m->school->geofence_radius_m} m. Presensi ditolak."];
        }

        return null;
    }

    /** Jarak garis lurus (Haversine) ke titik sekolah dalam meter; null bila sekolah belum punya titik. */
    public static function distance(Meeting $m, float $lat, float $lng): ?int
    {
        $s = $m->school;

        if ($s->latitude === null || $s->longitude === null) {
            return null;
        }

        $r = 6371000;
        $p1 = deg2rad($lat);
        $p2 = deg2rad((float) $s->latitude);
        $a = sin(($p2 - $p1) / 2) ** 2 + cos($p1) * cos($p2) * sin(deg2rad((float) $s->longitude - $lng) / 2) ** 2;

        return (int) round(2 * $r * asin(min(1, sqrt($a))));
    }

    private static function logAttempt(string $type, Meeting $m, Tutor $tutor, CarbonImmutable $at, bool $offline, array $fix, int $accuracy, ?int $distance, bool $accepted, ?string $reason): void
    {
        AttendanceAttempt::query()->create(['meeting_id' => $m->id, 'tutor_id' => $tutor->id, 'type' => $type === 'in' ? 'in' : 'out', 'attempted_at' => $at, 'received_at' => now(), 'offline' => $offline,
            'accepted' => $accepted, 'reject_reason' => $reason === null ? null : mb_substr($reason, 0, 120), 'latitude' => $fix['lat'], 'longitude' => $fix['lng'], 'accuracy_meters' => max(0, $accuracy), 'distance_meters' => $distance]);
    }

    /**
     * Riwayat percobaan presensi tentor ini beserta status dan alasan penolakan (AC-TN-14.7).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function history(Tutor $tutor, int $limit = 100): Collection
    {
        $attempts = AttendanceAttempt::query()->where('tutor_id', $tutor->id)->with('tutor:id')->orderByDesc('attempted_at')->orderByDesc('id')->limit($limit)->get();
        $meetings = Meeting::query()->with('school:id,name')->whereIn('id', $attempts->pluck('meeting_id'))->get()->keyBy('id');
        $att = Attendance::query()->where('tutor_id', $tutor->id)->whereIn('meeting_id', $attempts->pluck('meeting_id'))->get()->keyBy('meeting_id');

        return $attempts->map(fn (AttendanceAttempt $t) => [
            'id' => $t->id, 'meeting_id' => $t->meeting_id, 'type' => $t->type, 'type_label' => $t->type === 'in' ? 'Masuk' : 'Pulang', 'at' => $t->attempted_at->toIso8601String(),
            'school' => $meetings->get($t->meeting_id)?->school?->name, 'date' => $meetings->get($t->meeting_id)?->date->toDateString(),
            'accepted' => $t->accepted, 'reject_reason' => $t->reject_reason, 'distance_meters' => $t->distance_meters, 'offline' => (bool) $t->offline,
            'status_label' => $att->get($t->meeting_id)?->status->label(), 'flags' => $att->get($t->meeting_id) ? Attendances::flags($att->get($t->meeting_id)) : [],
        ]);
    }

    /**
     * Pengingat presensi pulang: pada jam selesai sesi dan pada `checkout_reminder_time` (AC-TN-14.5). Maksimal dua kali per sesi.
     */
    public static function sendCheckoutReminders(): int
    {
        $time = (string) (app(PolicyParameters::class)->getOrNull('checkout_reminder_time') ?? '20:00');
        $sent = 0;

        $rows = Attendance::query()->with(['meeting', 'tutor.user'])->whereNotNull('check_in_at')->whereNull('check_out_at')->whereNull('corrected_check_out_at')->where('checkout_reminders', '<', 2)
            ->whereHas('meeting', fn ($q) => $q->where('status', MeetingStatus::Published)->whereDate('date', today()->toDateString()))->limit(500)->get();

        foreach ($rows as $a) {
            $end = $a->meeting->date->toImmutable()->setTimeFromTimeString((string) $a->meeting->ends_at);
            $due = $a->checkout_reminders === 0 ? $end : max($end, $a->meeting->date->toImmutable()->setTimeFromTimeString($time));

            if (now()->lt($due) || $a->tutor?->user === null) {
                continue;
            }

            $a->increment('checkout_reminders');
            Notifier::send($a->tutor->user, new EdukomNotification('attendance.checkout_reminder', 'Presensi pulang belum dilakukan', 'Anda belum presensi pulang pada sesi hari ini. Lakukan presensi pulang atau ajukan koreksi.', 'meeting', $a->meeting_id));
            $sent++;
        }

        return $sent;
    }
}
