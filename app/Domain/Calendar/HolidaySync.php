<?php

namespace App\Domain\Calendar;

use App\Domain\ApiIndonesia\ApiIndonesia;
use App\Models\NationalHoliday;

/**
 * Menyalin hari libur dari API Indonesia ke tabel libur nasional.
 * Aman diulang: baris manual tidak pernah ditimpa, baris lama tidak pernah dihapus, dan tahun yang
 * belum tersedia di sumber (daftar kosong) tidak mengubah apa pun.
 */
class HolidaySync
{
    public function __construct(private ApiIndonesia $api) {}

    /** @return array{year:int,fetched:int,created:int,updated:int,skipped_manual:int} */
    public function run(int $year): array
    {
        $rows = $this->api->holidays($year);
        $result = ['year' => $year, 'fetched' => count($rows), 'created' => 0, 'updated' => 0, 'skipped_manual' => 0];

        foreach ($rows as $row) {
            $existing = NationalHoliday::query()->whereDate('date', $row['date'])->first();

            if ($existing === null) {
                NationalHolidays::create([
                    'date' => $row['date'], 'name' => $row['name'], 'type' => $row['type'],
                    'external_id' => $row['id'], 'synced_at' => now(),
                ]);
                $result['created']++;
            } elseif ($existing->external_id === null) {
                $result['skipped_manual']++;
            } elseif ($existing->name !== $row['name'] || $existing->type !== $row['type']) {
                NationalHolidays::update($existing, ['name' => $row['name'], 'type' => $row['type'], 'synced_at' => now()]);
                $result['updated']++;
            } else {
                $existing->forceFill(['synced_at' => now()])->save();
            }
        }

        return $result;
    }
}
