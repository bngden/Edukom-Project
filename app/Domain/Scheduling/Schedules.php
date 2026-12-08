<?php

namespace App\Domain\Scheduling;

use App\Domain\Audit\Audit;
use App\Domain\Calendar\ClockTime;
use App\Domain\Calendar\SchoolCalendar;
use App\Domain\School\Schools;
use App\Enums\MeetingStatus;
use App\Enums\ScheduleStatus;
use App\Exceptions\ApiException;
use App\Models\Meeting;
use App\Models\MeetingTutor;
use App\Models\NationalHoliday;
use App\Models\Schedule;
use App\Models\ScheduleAgreement;
use App\Models\ScheduleAgreementRow;
use App\Models\ScheduleRow;
use App\Models\School;
use App\Models\Tutor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Penyusunan jadwal per kesepakatan Lengkap (AD-07). Jadwal Draf boleh disimpan walau ada Pertemuan Tidak Lolos;
 * Selesaikan Penyusunan menolak selama masih ada yang Tidak Lolos, lalu seluruh Pertemuan menjadi Siap Terbit.
 */
class Schedules
{
    /**
     * Buat jadwal dari kesepakatan Lengkap versi terbaru (AC-AD-07.1). Satu kesepakatan = satu jadwal.
     */
    public static function create(ScheduleAgreement $agreement): Schedule
    {
        return DB::transaction(function () use ($agreement) {
            $agreement = ScheduleAgreement::query()->lockForUpdate()->with(['school', 'rows'])->findOrFail($agreement->id);
            Schools::assertActive($agreement->school);

            if ($agreement->supersededBy()->exists()) {
                throw ApiException::conflict('Kesepakatan ini sudah diganti versi baru. Susun jadwal dari versi terbaru.', [], 'AGREEMENT_SUPERSEDED');
            }

            if (! $agreement->isComplete()) {
                throw ApiException::conflict(
                    'Jadwal hanya dapat disusun dari kesepakatan berstatus Lengkap. Belum diisi: '.implode(', ', $agreement->missingFields()).'.',
                    [],
                    'AGREEMENT_INCOMPLETE',
                );
            }

            if (Schedule::query()->where('schedule_agreement_id', $agreement->id)->exists()) {
                throw ApiException::conflict('Kesepakatan ini sudah memiliki jadwal.', [], 'SCHEDULE_EXISTS');
            }

            $schedule = Schedule::query()->create([
                'school_id' => $agreement->school_id,
                'schedule_agreement_id' => $agreement->id,
                'academic_year' => $agreement->academic_year,
                'semester' => $agreement->semester,
                'status' => ScheduleStatus::Draft,
                'created_by' => auth()->id(),
            ]);

            Audit::record('schedule.created', self::subject($schedule), null, [
                'agreement_id' => $agreement->id,
                'rows' => $agreement->rows->count(),
            ]);

            return $schedule;
        });
    }

    /**
     * Tunjuk satu atau dua tentor berbeda untuk satu baris kesepakatan, lalu bentuk Pertemuan mingguan baris itu
     * (AC-AD-07.3, 07.4). Penunjukan ulang mempertahankan id Pertemuan pada tanggal yang sama.
     *
     * @param  array{tutor_id: int, second_tutor_id?: int|null, coordination_notes?: array<int|string, string|null>}  $data
     */
    public static function assignRow(Schedule $schedule, ScheduleAgreementRow $agreementRow, array $data): ScheduleRow
    {
        return DB::transaction(function () use ($schedule, $agreementRow, $data) {
            $schedule = self::lockedDraft($schedule);
            self::assertRowOf($schedule, $agreementRow);

            $tutorIds = self::validatedTutors($data);
            $row = ScheduleRow::query()->firstOrNew(['schedule_id' => $schedule->id, 'schedule_agreement_row_id' => $agreementRow->id]);
            $before = $row->exists ? self::rowSnapshot($row) : null;

            $row->fill(['tutor_id' => $tutorIds[0], 'second_tutor_id' => $tutorIds[1] ?? null])->save();
            self::buildMeetings($schedule, $row, $agreementRow, $data['coordination_notes'] ?? []);

            Audit::record('schedule.row_assigned', self::subject($schedule), $before, self::rowSnapshot($row->refresh()));

            return $row;
        });
    }

    /**
     * Kosongkan penunjukan tentor satu baris; Pertemuan Draf baris itu dihapus.
     */
    public static function clearRow(Schedule $schedule, ScheduleAgreementRow $agreementRow): void
    {
        DB::transaction(function () use ($schedule, $agreementRow) {
            $schedule = self::lockedDraft($schedule);
            self::assertRowOf($schedule, $agreementRow);

            $row = ScheduleRow::query()->where('schedule_id', $schedule->id)->where('schedule_agreement_row_id', $agreementRow->id)->first();

            if ($row === null) {
                return;
            }

            Audit::record('schedule.row_cleared', self::subject($schedule), self::rowSnapshot($row), null);
            $row->meetings()->each(fn (Meeting $m) => $m->delete());
            $row->delete();
        });
    }

    /**
     * Pindahkan jadwal Draf ke versi baru kesepakatan (D13). Baris dengan program, kelompok, hari, dan jam mulai yang
     * sama membawa tentor dan dasar koordinasinya, lalu Pertemuannya dibentuk ulang; baris yang hilang dihapus
     * beserta Pertemuan Drafnya; baris baru muncul sebagai kelompok tanpa Pertemuan. Dipanggil di dalam transaksi
     * penyimpanan versi baru.
     */
    public static function moveToAgreement(Schedule $schedule, ScheduleAgreement $agreement): Schedule
    {
        return DB::transaction(function () use ($schedule, $agreement) {
            $schedule = self::lockedDraft($schedule);
            $signature = fn (ScheduleAgreementRow $r) => implode('|', [$r->program_id, $r->learning_group_id, $r->weekday->value, ClockTime::toStorage($r->starts_at)]);
            $available = $agreement->rows()->with('group.division.classes')->get()->groupBy($signature);

            $schedule->forceFill(['schedule_agreement_id' => $agreement->id])->save();
            $schedule->setRelation('agreement', $agreement);
            $kept = 0;
            $removed = 0;

            foreach (ScheduleRow::query()->where('schedule_id', $schedule->id)->with(['agreementRow', 'meetings.tutors'])->get() as $row) {
                $match = $available->get($signature($row->agreementRow))?->shift();

                if ($match === null) {
                    $row->meetings->each(fn (Meeting $m) => $m->delete());
                    $row->delete();
                    $removed++;

                    continue;
                }

                $notes = $row->meetings->first()?->tutors->mapWithKeys(fn (MeetingTutor $t) => [$t->tutor_id => $t->coordination_note])->all() ?? [];
                $row->forceFill(['schedule_agreement_row_id' => $match->id])->save();
                self::buildMeetings($schedule, $row, $match, $notes);
                $kept++;
            }

            Audit::record('schedule.agreement_revised', self::subject($schedule), null, [
                'agreement_id' => $agreement->id,
                'rows_kept' => $kept,
                'rows_removed' => $removed,
            ]);

            return $schedule;
        });
    }

    /**
     * Selesaikan Penyusunan (AC-AD-07.9): ditolak bila ada baris tanpa tentor atau Pertemuan Tidak Lolos. Bila
     * lolos, jadwal dan seluruh Pertemuannya menjadi Siap Terbit dan terkunci (AC-AD-07.10).
     */
    public static function complete(Schedule $schedule): Schedule
    {
        return DB::transaction(function () use ($schedule) {
            $schedule = self::lockedDraft($schedule);
            $schedule->load('agreement.rows.group', 'rows');

            $unassigned = $schedule->agreement->rows->whereNotIn('id', $schedule->rows->pluck('schedule_agreement_row_id'));

            if ($unassigned->isNotEmpty()) {
                throw ApiException::conflict(
                    'Masih ada kelompok yang belum memiliki Pertemuan: '.$unassigned->map(fn (ScheduleAgreementRow $r) => $r->group?->name.' ('.$r->label().')')->join(', ').'.',
                    ['rows' => $unassigned->pluck('id')->values()->all()],
                    'SCHEDULE_ROWS_UNASSIGNED',
                );
            }

            $results = ScheduleChecks::forSchedule($schedule);
            $summary = ScheduleChecks::summary($results);

            if ($results === []) {
                throw ApiException::conflict('Jadwal belum memiliki Pertemuan.', [], 'SCHEDULE_EMPTY');
            }

            if ($summary['failed'] !== []) {
                throw ApiException::conflict(
                    count($summary['failed']).' Pertemuan masih Tidak Lolos. Perbaiki sebelum menyelesaikan penyusunan.',
                    ['meetings' => $summary['failed']],
                    'SCHEDULE_HAS_FAILED_MEETINGS',
                );
            }

            $count = $schedule->meetings()->where('status', MeetingStatus::Draft)->update(['status' => MeetingStatus::Ready]);
            $schedule->forceFill(['status' => ScheduleStatus::Ready, 'completed_at' => now(), 'completed_by' => auth()->id()])->save();

            Audit::record('schedule.completed', self::subject($schedule), ['status' => ScheduleStatus::Draft->label()], [
                'status' => ScheduleStatus::Ready->label(),
                'meetings' => $count,
                'unchecked' => $summary['unchecked'],
            ]);

            return $schedule;
        });
    }

    /**
     * Tanggal Pertemuan satu baris: setiap pekan pada hari baris, dari tanggal mulai sampai tanggal akhir
     * pelaksanaan kesepakatan. Dilewati beserta alasannya: libur nasional, tanggal tidak efektif, dan tanggal yang
     * jam mulainya sudah lewat saat jadwal disusun (AC-AD-07.4).
     *
     * @return array{dates: list<string>, skipped: list<array{date: string, reason: string}>}
     */
    public static function datesFor(Schedule $schedule, ScheduleAgreementRow $agreementRow): array
    {
        $agreement = $schedule->agreement;
        $first = $agreement->starts_on;
        $last = $agreement->ends_on;
        $weekday = $agreementRow->weekday->value;
        $start = $agreementRow->startMinutes();
        $classes = $agreementRow->group->division->classes;

        $calendar = SchoolCalendar::between($schedule->school, $first, $last);
        $holidays = $calendar['holidays']->keyBy(fn (NationalHoliday $h) => $h->date->toDateString());
        $now = CarbonImmutable::now(config('app.timezone'));

        $dates = [];
        $skipped = [];

        for ($day = $first->addDays(($weekday - $first->dayOfWeekIso + 7) % 7); $day->lte($last); $day = $day->addWeek()) {
            $key = $day->toDateString();
            $end = $start + (int) SchoolCalendar::sessionMinutes($day);

            if (CarbonImmutable::parse($key.' '.$agreementRow->starts_at, config('app.timezone'))->lte($now)) {
                $skipped[] = ['date' => $key, 'reason' => 'Sudah lewat saat jadwal disusun'];
            } elseif ($holiday = $holidays->get($key)) {
                $skipped[] = ['date' => $key, 'reason' => "Libur nasional: {$holiday->name}"];
            } elseif ($hit = $calendar['non_effective']->first(fn ($ne) => $ne->affects($day, $classes, $start, $end))) {
                $skipped[] = ['date' => $key, 'reason' => "Tanggal tidak efektif: {$hit->description}"];
            } else {
                $dates[] = $key;
            }
        }

        return ['dates' => $dates, 'skipped' => $skipped];
    }

    /**
     * @param  array<int|string, string|null>  $coordinationNotes  tutor_id => dasar koordinasi (Belum Mengisi)
     */
    private static function buildMeetings(Schedule $schedule, ScheduleRow $row, ScheduleAgreementRow $agreementRow, array $coordinationNotes): void
    {
        $schedule->loadMissing(['school', 'agreement']);
        $agreementRow->loadMissing('group.division.classes');

        ['dates' => $dates, 'skipped' => $skipped] = self::datesFor($schedule, $agreementRow);
        $row->forceFill(['skipped_dates' => $skipped])->save();

        $existing = $row->meetings()->get()->keyBy(fn (Meeting $m) => $m->date->toDateString());
        $existing->reject(fn (Meeting $m, string $date) => in_array($date, $dates, true))->each(fn (Meeting $m) => $m->delete());

        $start = $agreementRow->startMinutes();
        $tutorIds = $row->tutorIds();

        foreach ($dates as $date) {
            $duration = SchoolCalendar::sessionMinutes(CarbonImmutable::parse($date));

            if ($duration === null) {
                throw ApiException::conflict('Durasi sesi belum dikonfigurasi Owner, jadi jam selesai belum dapat dihitung.', [], 'SESSION_DURATION_NOT_CONFIGURED');
            }

            $meeting = $existing->get($date) ?? new Meeting(['schedule_row_id' => $row->id, 'date' => $date, 'status' => MeetingStatus::Draft]);
            $meeting->fill([
                'schedule_id' => $schedule->id,
                'school_id' => $schedule->school_id,
                'program_id' => $agreementRow->program_id,
                'learning_group_id' => $agreementRow->learning_group_id,
                'starts_at' => ClockTime::toStorage($agreementRow->starts_at),
                'ends_at' => ClockTime::toStorage(ClockTime::format($start + $duration)),
            ])->save();

            $meeting->tutors()->whereNotIn('tutor_id', $tutorIds)->delete();

            foreach ($tutorIds as $position => $tutorId) {
                $note = $coordinationNotes[$tutorId] ?? null;

                MeetingTutor::query()->updateOrCreate(
                    ['meeting_id' => $meeting->id, 'tutor_id' => $tutorId],
                    [
                        'position' => $position + 1,
                        'coordination_note' => filled($note) ? trim($note) : null,
                        // Ketersediaan tentor (TN-01) belum ada: setiap tentor Belum Mengisi (AC-AD-07.6).
                        'availability_unconfirmed' => true,
                    ],
                );
            }
        }

        $row->unsetRelation('meetings');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<int>
     */
    private static function validatedTutors(array $data): array
    {
        $ids = array_values(array_map('intval', array_filter([$data['tutor_id'] ?? null, $data['second_tutor_id'] ?? null])));

        if (count($ids) === 2 && $ids[0] === $ids[1]) {
            throw ApiException::validation('Tentor kedua harus berbeda dari tentor pertama.', ['second_tutor_id' => ['Pilih tentor yang berbeda.']]);
        }

        if ($ids === [] || Tutor::query()->whereIn('id', $ids)->count() !== count($ids)) {
            throw ApiException::validation('Tentor tidak ditemukan.', ['tutor_id' => ['Pilih tentor yang terdaftar.']]);
        }

        return $ids;
    }

    private static function assertRowOf(Schedule $schedule, ScheduleAgreementRow $agreementRow): void
    {
        abort_unless($agreementRow->schedule_agreement_id === $schedule->schedule_agreement_id, 404);
    }

    private static function lockedDraft(Schedule $schedule): Schedule
    {
        $schedule = Schedule::query()->lockForUpdate()->with(['school', 'agreement'])->findOrFail($schedule->id);

        if (! $schedule->isDraft()) {
            throw ApiException::conflict(
                'Jadwal berstatus '.$schedule->status->label().' dan tidak dapat diubah. Kembalikan ke Draf pada penerbitan jadwal.',
                [],
                'SCHEDULE_NOT_DRAFT',
            );
        }

        return $schedule;
    }

    /**
     * @return array<string, mixed>
     */
    private static function rowSnapshot(ScheduleRow $row): array
    {
        $row->loadMissing(['agreementRow.group', 'tutor', 'secondTutor']);

        return [
            'row' => $row->agreementRow?->group?->name.' · '.$row->agreementRow?->label(),
            'tutors' => array_values(array_filter([$row->tutor?->name, $row->secondTutor?->name])),
            'meetings' => $row->meetings()->count(),
        ];
    }

    /**
     * Riwayat jadwal dicatat pada sekolahnya agar muncul pada riwayat sekolah (AD-39).
     *
     * @return array{type: string, id: int, label: string}
     */
    private static function subject(Schedule $schedule): array
    {
        $schedule->loadMissing('school');

        return [
            'type' => (new School)->getMorphClass(),
            'id' => $schedule->school_id,
            'label' => $schedule->school->name.' — jadwal '.$schedule->periodLabel(),
        ];
    }
}
