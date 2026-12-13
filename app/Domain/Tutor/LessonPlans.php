<?php

namespace App\Domain\Tutor;

use App\Domain\Audit\Audit;
use App\Domain\Notification\Notifier;
use App\Domain\Policy\PolicyParameters;
use App\Exceptions\ApiException;
use App\Models\Meeting;
use App\Models\MeetingLessonPlan;
use App\Models\MeetingReport;
use App\Models\Tutor;
use App\Notifications\EdukomNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Materi rencana mengajar per Pertemuan dan per Tentor (TN-03). Berversi; terkunci setelah laporan dikirim.
 * Hak mengikuti Penugasan Sah: tentor yang sudah digantikan tidak lagi dapat mengisi.
 */
class LessonPlans
{
    public static function deadline(Meeting $m): ?CarbonImmutable
    {
        $d = app(PolicyParameters::class)->getOrNull('lesson_plan_deadline', $m->date);

        return $d === null ? null : $m->date->toImmutable()->subDays((int) $d['days_before'])->setTimeFromTimeString((string) ($d['time'] ?? '23:59'));
    }

    public static function isLocked(Meeting $m): bool
    {
        return MeetingReport::query()->where('meeting_id', $m->id)->exists();
    }

    public static function latest(Meeting $m, Tutor $tutor): ?MeetingLessonPlan
    {
        return MeetingLessonPlan::query()->where('meeting_id', $m->id)->where('tutor_id', $tutor->id)->orderByDesc('version')->first();
    }

    /** Status materi milik tentor: filled / missing (lewat tenggat, kosong) / pending / locked. */
    public static function status(Meeting $m, Tutor $tutor): string
    {
        $has = self::latest($m, $tutor) !== null;
        $deadline = self::deadline($m);

        return match (true) {
            self::isLocked($m) => $has ? 'locked' : 'missing',
            $has => 'filled',
            $deadline !== null && now()->gt($deadline) => 'missing',
            default => 'pending',
        };
    }

    public static function statusLabel(string $status): string
    {
        return ['filled' => 'Sudah diisi', 'locked' => 'Sudah diisi (terkunci)', 'missing' => 'Materi Belum Terisi', 'pending' => 'Belum diisi'][$status];
    }

    /**
     * Materi saya, riwayat versi, dan materi rekan (baca saja).
     *
     * @return array<string, mixed>
     */
    public static function show(Meeting $m, Tutor $tutor): array
    {
        $mine = self::latest($m, $tutor);
        $status = self::status($m, $tutor);
        $deadline = self::deadline($m);
        $peers = $m->tutors()->with('tutor:id,name')->where('tutor_id', '!=', $tutor->id)->where('is_valid_assignment', true)->get()
            ->map(function ($mt) use ($m) {
                $p = self::latest($m, $mt->tutor);

                return ['tutor_id' => $mt->tutor_id, 'name' => $mt->tutor->name, 'content' => $p?->content, 'version' => $p?->version, 'saved_at' => $p?->saved_at->toIso8601String()];
            })->values()->all();

        return [
            'meeting_id' => $m->id, 'content' => $mine?->content, 'version' => $mine?->version, 'saved_at' => $mine?->saved_at->toIso8601String(),
            'status' => $status, 'status_label' => self::statusLabel($status), 'locked' => self::isLocked($m),
            'deadline_at' => $deadline?->toIso8601String(),
            'history' => MeetingLessonPlan::query()->where('meeting_id', $m->id)->where('tutor_id', $tutor->id)->orderByDesc('version')->get(['version', 'saved_at'])
                ->map(fn ($v) => ['version' => $v->version, 'saved_at' => $v->saved_at->toIso8601String()])->all(),
            'peers' => $peers,
        ];
    }

    public static function save(Meeting $m, Tutor $tutor, string $content): MeetingLessonPlan
    {
        if (self::isLocked($m)) {
            throw ApiException::locked('Laporan Pertemuan sudah dikirim, materi rencana terkunci.');
        }

        return DB::transaction(function () use ($m, $tutor, $content) {
            // Kunci baris Pertemuan agar versi tidak bentrok pada simpan bersamaan.
            Meeting::query()->whereKey($m->id)->lockForUpdate()->first();
            $version = (int) MeetingLessonPlan::query()->where('meeting_id', $m->id)->where('tutor_id', $tutor->id)->max('version') + 1;
            $plan = MeetingLessonPlan::query()->create(['meeting_id' => $m->id, 'tutor_id' => $tutor->id, 'version' => $version, 'content' => $content, 'saved_at' => now()]);
            Audit::record('lesson_plan.saved', $plan, null, ['Pertemuan' => $m->id, 'Versi' => $version]);

            return $plan;
        });
    }

    /**
     * Pengingat sekali per Pertemuan dan tentor yang materinya masih kosong setelah tenggat (AC-TN-03.3).
     */
    public static function sendReminders(): int
    {
        $sent = 0;
        $meetings = Meeting::query()->where('status', 'published')->whereDate('date', '>=', today()->toDateString())->whereDate('date', '<=', today()->addDays(60)->toDateString())
            ->with('tutors.tutor.user')->orderBy('date')->limit(1000)->get();

        foreach ($meetings as $m) {
            $deadline = self::deadline($m);

            if ($deadline === null || now()->lte($deadline) || self::isLocked($m)) {
                continue;
            }

            foreach ($m->tutors->where('is_valid_assignment', true) as $mt) {
                if (self::latest($m, $mt->tutor) !== null || $mt->tutor->user === null) {
                    continue;
                }

                $created = DB::table('lesson_plan_reminders')->insertOrIgnore(['meeting_id' => $m->id, 'tutor_id' => $mt->tutor_id, 'sent_at' => now()]);

                if ($created) {
                    Notifier::send($mt->tutor->user, new EdukomNotification('lesson_plan.missing', 'Materi rencana belum terisi', 'Materi rencana untuk sesi '.$m->date->format('d/m/Y').' belum diisi dan sudah melewati tenggat.', 'meeting', $m->id));
                    $sent++;
                }
            }
        }

        return $sent;
    }
}
