<?php

namespace App\Domain\Scheduling;

use App\Domain\Administration\DocumentObligations;
use App\Domain\Audit\Audit;
use App\Domain\Calendar\ClockTime;
use App\Domain\Calendar\SchoolCalendar;
use App\Domain\FollowUp\FollowUps;
use App\Domain\Notification\Notifier;
use App\Domain\School\Schools;
use App\Domain\Tutor\TutorAvailabilities;
use App\Enums\AvailabilityStatus;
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
use App\Models\User;
use App\Notifications\EdukomNotification;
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

            if (($unchecked = ScheduleChecks::uncheckedLaptops($results)) > 0) {
                FollowUps::openLaptopCheck($schedule, $unchecked);
            }

            return $schedule;
        });
    }

    /**
     * Konfirmasi Admin atas pemeriksaan laptop yang Belum Diperiksa (AC-AD-08.2). Hanya untuk jadwal Siap Terbit.
     */
    public static function confirmLaptopCheck(Schedule $schedule): Schedule
    {
        return DB::transaction(function () use ($schedule) {
            $schedule = self::lockedReady($schedule);
            self::markLaptopConfirmed($schedule);

            return $schedule;
        });
    }

    /**
     * Kembalikan ke Draf disertai catatan (AC-AD-08.3). Seluruh Pertemuan kembali Draf dan dapat diubah; konfirmasi
     * laptop dihapus agar dikonfirmasi ulang setelah perbaikan.
     */
    public static function returnToDraft(Schedule $schedule, string $note): Schedule
    {
        $note = trim($note);

        if ($note === '') {
            throw ApiException::validation('Catatan pengembalian wajib diisi.', ['note' => ['Tulis alasan jadwal dikembalikan ke Draf.']]);
        }

        return DB::transaction(function () use ($schedule, $note) {
            $schedule = self::lockedReady($schedule);
            $schedule->meetings()->where('status', MeetingStatus::Ready)->update(['status' => MeetingStatus::Draft]);
            $schedule->forceFill([
                'status' => ScheduleStatus::Draft,
                'return_note' => $note,
                'returned_at' => now(),
                'returned_by' => auth()->id(),
                'laptop_check_confirmed_at' => null,
                'laptop_check_confirmed_by' => null,
            ])->save();

            FollowUps::resolveLaptopCheck($schedule, 'Jadwal dikembalikan ke Draf; jumlah laptop diperiksa lagi saat penyusunan diselesaikan.');

            Audit::record('schedule.returned_to_draft', self::subject($schedule), ['status' => ScheduleStatus::Ready->label()], ['status' => ScheduleStatus::Draft->label()], $note);

            return $schedule;
        });
    }

    /**
     * Terbitkan jadwal Siap Terbit (AC-AD-08.4–08.7). Sepuluh pemeriksaan diulang; bila satu Pertemuan saja Tidak
     * Lolos, seluruh Pertemuan dikembalikan ke Draf (tersimpan) lalu 409 PUBLISH_FAILED beserta daftarnya. Bila lolos,
     * Pertemuan Terbit, tentornya menjadi Penugasan Sah, dan tentor menerima pemberitahuan setelah commit.
     * Laporan kosong (TN-07) dan kebutuhan distribusi (AD-31) belum dibentuk.
     */
    public static function publish(Schedule $schedule, bool $confirmLaptopCheck = false): Schedule
    {
        $outcome = DB::transaction(function () use ($schedule, $confirmLaptopCheck) {
            $schedule = self::lockedReady($schedule);

            if ($confirmLaptopCheck) {
                self::markLaptopConfirmed($schedule);
            }

            $results = ScheduleChecks::forSchedule($schedule);
            $summary = ScheduleChecks::summary($results);

            if (ScheduleChecks::uncheckedLaptops($results) > 0 && $schedule->laptop_check_confirmed_at === null) {
                throw ApiException::conflict(
                    'Jumlah laptop belum diperiksa karena data laptop belum dicatat. Centang konfirmasi jumlah laptop, lalu pilih Terbitkan lagi.',
                    [],
                    'LAPTOP_CHECK_UNCONFIRMED',
                );
            }

            if ($summary['failed'] !== []) {
                $schedule->meetings()->where('status', MeetingStatus::Ready)->update(['status' => MeetingStatus::Draft]);
                $schedule->forceFill(['status' => ScheduleStatus::Draft, 'laptop_check_confirmed_at' => null, 'laptop_check_confirmed_by' => null])->save();
                FollowUps::resolveLaptopCheck($schedule, 'Penerbitan dibatalkan dan jadwal kembali ke Draf; jumlah laptop diperiksa lagi saat penyusunan diselesaikan.');
                Audit::record('schedule.publish_failed', self::subject($schedule), null, ['failed_meetings' => count($summary['failed'])]);

                return ['failed' => $summary['failed']];
            }

            $meetingIds = $schedule->meetings()->where('status', MeetingStatus::Ready)->pluck('id');
            Meeting::query()->whereIn('id', $meetingIds)->update(['status' => MeetingStatus::Published, 'published_at' => now(), 'published_by' => auth()->id()]);
            MeetingTutor::query()->whereIn('meeting_id', $meetingIds)->update(['is_valid_assignment' => true]);
            $schedule->forceFill(['status' => ScheduleStatus::Published, 'published_at' => now(), 'published_by' => auth()->id()])->save();

            $tutorIds = MeetingTutor::query()->whereIn('meeting_id', $meetingIds)->distinct()->pluck('tutor_id');
            DB::afterCommit(fn () => DocumentObligations::sync());
            self::notifyTutors($schedule, $tutorIds->all(), $meetingIds->count());

            Audit::record('schedule.published', self::subject($schedule), ['status' => ScheduleStatus::Ready->label()], [
                'status' => ScheduleStatus::Published->label(),
                'meetings' => $meetingIds->count(),
                'tutors' => $tutorIds->count(),
            ]);

            return ['schedule' => $schedule];
        });

        if (isset($outcome['failed'])) {
            throw ApiException::conflict(
                'Penerbitan dibatalkan: '.count($outcome['failed']).' Pertemuan tidak lolos pemeriksaan ulang. Seluruh Pertemuan dikembalikan ke Draf.',
                ['meetings' => $outcome['failed']],
                'PUBLISH_FAILED',
            );
        }

        return $outcome['schedule'];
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
                        // Belum Mengisi bila tentor belum menyatakan ketersediaan pada hari dan tanggal ini (AC-AD-07.6).
                        'availability_unconfirmed' => ($tutor = Tutor::query()->find($tutorId)) === null || TutorAvailabilities::statusForMeeting($tutor, $meeting) !== AvailabilityStatus::Available,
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

    private static function lockedReady(Schedule $schedule): Schedule
    {
        $schedule = Schedule::query()->lockForUpdate()->with(['school', 'agreement'])->findOrFail($schedule->id);

        if (! $schedule->isReady()) {
            throw ApiException::conflict(
                'Hanya jadwal berstatus Siap Terbit yang dapat diterbitkan atau dikembalikan ke Draf. Status sekarang: '.$schedule->status->label().'.',
                [],
                'SCHEDULE_NOT_READY',
            );
        }

        return $schedule;
    }

    private static function markLaptopConfirmed(Schedule $schedule): void
    {
        if ($schedule->laptop_check_confirmed_at !== null) {
            return;
        }

        $schedule->forceFill(['laptop_check_confirmed_at' => now(), 'laptop_check_confirmed_by' => auth()->id()])->save();
        Audit::record('schedule.laptop_check_confirmed', self::subject($schedule), null, ['confirmed' => true]);
    }

    /**
     * Satu pemberitahuan per tentor per jadwal (AC-AD-08.7), hanya untuk akun aktif. Tanpa data pribadi siswa.
     *
     * @param  list<int>  $tutorIds
     */
    private static function notifyTutors(Schedule $schedule, array $tutorIds, int $meetingCount): void
    {
        $users = User::query()
            ->whereIn('id', Tutor::query()->whereIn('id', $tutorIds)->whereNotNull('user_id')->select('user_id'))
            ->where('is_active', true)
            ->get();

        if ($users->isEmpty()) {
            return;
        }

        Notifier::send($users, new EdukomNotification(
            event: 'schedule.published',
            title: 'Jadwal mengajar terbit',
            message: "Jadwal {$schedule->school->name} {$schedule->periodLabel()} terbit dengan {$meetingCount} Pertemuan. Lihat Pertemuan yang ditugaskan kepada Anda.",
            subjectType: 'schedule',
            subjectId: $schedule->id,
        ));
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
    public static function subject(Schedule $schedule): array
    {
        $schedule->loadMissing('school');

        return [
            'type' => (new School)->getMorphClass(),
            'id' => $schedule->school_id,
            'label' => $schedule->school->name.' — jadwal '.$schedule->periodLabel(),
        ];
    }
}
