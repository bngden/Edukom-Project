<?php

namespace App\Console\Commands;

use App\Domain\ApiIndonesia\ApiIndonesiaUnavailable;
use App\Domain\Calendar\HolidaySync;
use Illuminate\Console\Command;

class SyncHolidays extends Command
{
    protected $signature = 'holidays:sync {year?* : Tahun yang disinkronkan; kosong = tahun ini dan tahun depan}';

    protected $description = 'Sinkronkan hari libur nasional dan cuti bersama dari API Indonesia';

    public function handle(HolidaySync $sync): int
    {
        $years = $this->argument('year') ?: [today()->year, today()->year + 1];

        foreach ($years as $year) {
            try {
                $r = $sync->run((int) $year);
            } catch (ApiIndonesiaUnavailable $e) {
                $this->error("Tahun {$year}: {$e->getMessage()}");

                return self::FAILURE;
            }
            $this->info("Tahun {$r['year']}: {$r['fetched']} dari sumber, {$r['created']} baru, {$r['updated']} diperbarui, {$r['skipped_manual']} manual dipertahankan.");
        }

        return self::SUCCESS;
    }
}
