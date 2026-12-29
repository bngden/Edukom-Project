<?php

namespace App\Domain\Calendar;

use App\Domain\Audit\Audit;
use App\Domain\FollowUp\FollowUps;
use App\Enums\FollowUpCause;
use App\Exceptions\ApiException;
use App\Models\Meeting;
use App\Models\NationalHoliday;
use Illuminate\Support\Facades\DB;

/**
 * Daftar libur nasional per tahun, berlaku untuk seluruh sekolah (AC-ADM-07.2). Boleh diubah dan dihapus
 * untuk memperbaiki salah input; setiap perubahan tercatat di riwayat.
 */
class NationalHolidays
{
    /**
     * @param  array{date: string, name: string, type?: string, external_id?: ?string, synced_at?: mixed}  $data
     */
    public static function create(array $data): NationalHoliday
    {
        return DB::transaction(function () use ($data) {
            self::assertDateFree($data['date']);

            $holiday = NationalHoliday::query()->create($data);
            Audit::record('national_holiday.created', self::subject($holiday), null, self::snapshot($holiday));
            self::review($holiday, [$holiday->date->toDateString()]);

            return $holiday;
        });
    }

    /**
     * @param  array{date?: string, name?: string, type?: string, synced_at?: mixed}  $data
     */
    public static function update(NationalHoliday $holiday, array $data): NationalHoliday
    {
        return DB::transaction(function () use ($holiday, $data) {
            if (isset($data['date'])) {
                self::assertDateFree($data['date'], $holiday->id);
            }

            $before = self::snapshot($holiday);
            $oldDate = $holiday->date->toDateString();
            $holiday->update($data);
            self::review($holiday, [$oldDate, $holiday->date->toDateString()]);
            Audit::record('national_holiday.updated', self::subject($holiday), $before, self::snapshot($holiday->refresh()));

            return $holiday;
        });
    }

    public static function delete(NationalHoliday $holiday): void
    {
        DB::transaction(function () use ($holiday) {
            Audit::record('national_holiday.deleted', self::subject($holiday), self::snapshot($holiday), null);
            $holiday->delete();
            self::review($holiday, [$holiday->date->toDateString()]);
        });
    }

    /**
     * Pertemuan Terbit pada tanggal lama dan baru diperiksa ulang (AC-AD-06.10): ditandai atau selesai otomatis.
     *
     * @param  list<string>  $dates
     */
    private static function review(NationalHoliday $holiday, array $dates): void
    {
        FollowUps::reviewMeetings(
            Meeting::query()->whereIn('date', array_values(array_unique($dates))),
            FollowUpCause::Calendar,
            ['type' => 'national_holiday', 'id' => $holiday->id, 'label' => 'Libur nasional: '.$holiday->name],
        );
    }

    private static function assertDateFree(string $date, ?int $exceptId = null): void
    {
        $taken = NationalHoliday::query()
            ->whereDate('date', $date)
            ->when($exceptId !== null, fn ($q) => $q->whereKeyNot($exceptId))
            ->exists();

        if ($taken) {
            throw ApiException::conflict('Tanggal ini sudah tercatat sebagai libur nasional.', [
                'date' => ['Tanggal ini sudah tercatat sebagai libur nasional.'],
            ], 'HOLIDAY_DATE_TAKEN');
        }
    }

    /**
     * @return array{date: string, name: string}
     */
    private static function snapshot(NationalHoliday $holiday): array
    {
        return ['date' => $holiday->date->toDateString(), 'name' => $holiday->name, 'type' => $holiday->type];
    }

    /**
     * Libur nasional bukan milik satu sekolah, jadi subjeknya dirinya sendiri (alias tanpa morph map).
     *
     * @return array{type: string, id: int, label: string}
     */
    private static function subject(NationalHoliday $holiday): array
    {
        return ['type' => 'national_holiday', 'id' => $holiday->id, 'label' => $holiday->name.' ('.$holiday->date->toDateString().')'];
    }
}
