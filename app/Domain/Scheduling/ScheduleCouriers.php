<?php

namespace App\Domain\Scheduling;

use App\Domain\Audit\Audit;
use App\Domain\Distribution\DistributionAssignments;
use App\Domain\Policy\PolicyParameters;
use App\Enums\DeviceSource;
use App\Enums\DistributionKind;
use App\Enums\MeetingStatus;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\DistributionAssignment;
use App\Models\Meeting;
use App\Models\Schedule;
use App\Models\ScheduleCourierDay;
use App\Models\ScheduleMeetingCourier;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Batch 10: kurir ditunjuk per hari saat menyusun jadwal (jam antar dan jemput), boleh kosong saat terbit.
 * Kurir hanya penunjukan; penugasan, unit laptop, dan pemindaian tetap di modul Distribusi (DistributionAssignments).
 */
class ScheduleCouriers
{
    /** Sekolah dengan komputer sendiri tidak memakai kurir. */
    public static function applies(Schedule $schedule): bool
    {
        $source = School::query()->find($schedule->school_id)?->deviceSourceFor($schedule->academic_year);

        return $source !== DeviceSource::SchoolComputer;
    }

    /** @return Collection<int, ScheduleCourierDay> weekday => rencana */
    public static function days(Schedule $schedule): Collection
    {
        return ScheduleCourierDay::query()->where('schedule_id', $schedule->id)->with('courier:id,name')->get()->keyBy('weekday');
    }

    /** @return Collection<int, User> */
    public static function couriers(): Collection
    {
        return DistributionAssignments::couriers();
    }

    /**
     * Tunjuk atau ganti kurir untuk satu hari. courierId kosong menghapus penunjukan (kembali ke "Belum ada kurir").
     *
     * @return list<string> peringatan (tidak menghalangi penyimpanan)
     */
    public static function saveDay(Schedule $schedule, int $weekday, ?int $courierId, ?string $delivery, ?string $pickup, ?string $note): array
    {
        abort_unless(self::applies($schedule), 404);
        $existing = ScheduleCourierDay::query()->where(['schedule_id' => $schedule->id, 'weekday' => $weekday])->first();

        if ($courierId === null) {
            if ($existing) {
                Audit::record('schedule.courier_cleared', $schedule, ['Hari' => $weekday, 'Kurir' => $existing->courier?->name], null);
                $existing->delete();
            }

            return [];
        }

        $courier = self::assertCourier($courierId);
        [$delivery, $pickup] = self::times($delivery, $pickup);

        $row = ScheduleCourierDay::query()->updateOrCreate(['schedule_id' => $schedule->id, 'weekday' => $weekday],
            ['courier_id' => $courier->id, 'delivery_time' => $delivery, 'pickup_time' => $pickup, 'note' => $note]);
        Audit::record('schedule.courier_assigned', $schedule, null, ['Hari' => $weekday, 'Kurir' => $courier->name, 'Antar' => substr($delivery, 0, 5), 'Jemput' => $pickup ? substr($pickup, 0, 5) : null]);

        return self::conflicts($schedule, $courier->id, $weekday, $delivery, $pickup);
    }

    /**
     * Ganti kurir untuk satu Pertemuan saja. Pertemuan yang sudah dimulai tidak dapat diubah.
     *
     * @return list<string>
     */
    public static function saveMeeting(Meeting $meeting, ?int $courierId, ?string $delivery, ?string $pickup, ?string $note): array
    {
        $schedule = $meeting->schedule;
        abort_unless(self::applies($schedule), 404);
        if ($meeting->status !== MeetingStatus::Published || $meeting->date->setTimeFromTimeString($meeting->starts_at)->lte(now())) {
            throw ApiException::conflict('Pertemuan ini sudah dimulai atau tidak aktif, kurirnya tidak dapat diganti.');
        }

        if ($courierId === null) {
            ScheduleMeetingCourier::query()->where('meeting_id', $meeting->id)->delete();

            return [];
        }

        $courier = self::assertCourier($courierId);
        [$delivery, $pickup] = self::times($delivery, $pickup);
        ScheduleMeetingCourier::query()->updateOrCreate(['meeting_id' => $meeting->id],
            ['courier_id' => $courier->id, 'delivery_time' => $delivery, 'pickup_time' => $pickup, 'note' => $note, 'needs_review_at' => null, 'review_note' => null]);
        Audit::record('schedule.meeting_courier_assigned', $schedule, null, ['Tanggal' => $meeting->date->toDateString(), 'Kurir' => $courier->name]);

        return self::conflicts($schedule, $courier->id, $meeting->date->dayOfWeekIso, $delivery, $pickup, $meeting->date->toDateString(), $meeting->id);
    }

    /**
     * Kurir efektif sebuah Pertemuan: penggantian untuk tanggal itu, kalau tidak ada maka kurir hari tersebut.
     *
     * @param  Collection<int, ScheduleCourierDay>  $days
     * @return array{courier: string, delivery: string, pickup: ?string, review: bool, own: bool}|null
     */
    public static function forMeeting(Meeting $meeting, Collection $days, Collection $overrides): ?array
    {
        $o = $overrides->get($meeting->id);
        if ($o) {
            return ['courier' => (string) $o->courier?->name, 'delivery' => substr((string) $o->delivery_time, 0, 5), 'pickup' => $o->pickup_time ? substr((string) $o->pickup_time, 0, 5) : null, 'review' => $o->needs_review_at !== null, 'own' => true];
        }
        $d = $days->get($meeting->date->dayOfWeekIso);

        return $d ? ['courier' => (string) $d->courier?->name, 'delivery' => substr((string) $d->delivery_time, 0, 5), 'pickup' => $d->pickup_time ? substr((string) $d->pickup_time, 0, 5) : null, 'review' => false, 'own' => false] : null;
    }

    /** @return Collection<int, ScheduleMeetingCourier> meeting_id => penggantian */
    public static function overrides(Schedule $schedule): Collection
    {
        return ScheduleMeetingCourier::query()->whereHas('meeting', fn ($q) => $q->where('schedule_id', $schedule->id))->with('courier:id,name')->get()->keyBy('meeting_id');
    }

    /**
     * Laptop pada Pertemuan: jumlah unit yang sudah dipilih di Distribusi (pengantaran aktif) dari kebutuhan. Null bila tidak berlaku.
     *
     * @return array{chosen: int, need: int}|null
     */
    public static function laptops(Meeting $meeting, int $need): ?array
    {
        $chosen = (int) DistributionAssignment::query()->where('kind', DistributionKind::Delivery)->whereIn('status', ['assigned', 'in_progress', 'completed'])
            ->whereHas('meetings', fn ($q) => $q->where('meetings.id', $meeting->id))->withCount('units')->get()->sum('units_count');

        return ['chosen' => min($chosen, $need), 'need' => $need];
    }

    /** Dipanggil saat Pertemuan dijadwalkan ulang atau dibatalkan: penggantian yang belum dimulai ditandai perlu ditinjau, tidak dihapus. */
    public static function meetingChanged(Meeting $meeting, string $message): void
    {
        $row = ScheduleMeetingCourier::query()->where('meeting_id', $meeting->id)->first();
        if ($row === null) {
            return;
        }
        $row->forceFill(['needs_review_at' => now(), 'review_note' => $message])->save();
        Audit::record('schedule.meeting_courier_review', $meeting->schedule, null, ['Perubahan' => $message]);
    }

    private static function assertCourier(int $id): User
    {
        $user = User::query()->where('role', Role::Kurir)->active()->find($id);
        if (! $user) {
            throw ApiException::validation('Kurir tidak valid.', ['courier_id' => ['Pilih Kurir yang aktif.']]);
        }

        return $user;
    }

    /** @return array{0: string, 1: ?string} */
    private static function times(?string $delivery, ?string $pickup): array
    {
        $ok = fn (?string $t) => $t !== null && preg_match('/^([01]\d|2[0-3]):[0-5]\d(:00)?$/', $t) === 1;
        if (! $ok($delivery)) {
            throw ApiException::validation('Jam antar tidak valid.', ['delivery_time' => ['Isi jam antar, misalnya 08.30.']]);
        }
        if ($pickup !== null && $pickup !== '' && ! $ok($pickup)) {
            throw ApiException::validation('Jam jemput tidak valid.', ['pickup_time' => ['Isi jam jemput, misalnya 12.15.']]);
        }
        $norm = fn (string $t) => strlen($t) === 5 ? $t.':00' : $t;

        return [$norm($delivery), $pickup ? $norm($pickup) : null];
    }

    /**
     * Peringatan bila kurir yang sama sudah bertugas di sekolah lain pada jam berdekatan (jeda dari parameter Owner).
     *
     * @return list<string>
     */
    private static function conflicts(Schedule $schedule, int $courierId, int $weekday, string $delivery, ?string $pickup, ?string $date = null, ?int $meetingId = null): array
    {
        $gap = (int) (app(PolicyParameters::class)->getOrNull('inter_school_gap_warning_minutes') ?? 0);
        $mine = array_values(array_filter([$delivery, $pickup]));
        $min = fn (string $t) => (int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2);
        $near = fn (array $other) => collect($other)->contains(fn ($o) => collect($mine)->contains(fn ($m) => abs($min($o) - $min($m)) < max($gap, 1)));
        $warnings = [];

        $days = ScheduleCourierDay::query()->where('courier_id', $courierId)->where('weekday', $weekday)->where('schedule_id', '!=', $schedule->id)
            ->whereHas('schedule', fn ($q) => $q->where('school_id', '!=', $schedule->school_id)->where('academic_year', $schedule->academic_year)->where('semester', $schedule->semester))
            ->with('schedule.school:id,name')->get();
        foreach ($days as $d) {
            if ($near(array_filter([(string) $d->delivery_time, (string) $d->pickup_time]))) {
                $warnings[] = 'Kurir ini juga bertugas di '.$d->schedule->school->name.' pada jam yang berdekatan.';
            }
        }

        if ($date !== null) {
            $others = ScheduleMeetingCourier::query()->where('courier_id', $courierId)->where('meeting_id', '!=', $meetingId)
                ->whereHas('meeting', fn ($q) => $q->whereDate('date', $date)->where('school_id', '!=', $schedule->school_id))->with('meeting.school:id,name')->get();
            foreach ($others as $o) {
                if ($near(array_filter([(string) $o->delivery_time, (string) $o->pickup_time]))) {
                    $warnings[] = 'Kurir ini juga bertugas di '.$o->meeting->school->name.' pada jam yang berdekatan.';
                }
            }
        }

        return array_values(array_unique($warnings));
    }
}
