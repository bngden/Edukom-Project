<?php

namespace App\Console\Commands;

use App\Domain\Readiness\ReadinessMonitor;
use Illuminate\Console\Command;

class SyncReadiness extends Command
{
    protected $signature = 'edukom:sync-readiness';

    protected $description = 'Selaraskan Daftar Tindak Lanjut dengan kesiapan perangkat Pertemuan dalam jendela peringatan (AD-10)';

    public function handle(): int
    {
        $count = ReadinessMonitor::sync();

        $this->info($count === null
            ? 'Jendela peringatan kesiapan belum dikonfigurasi Owner; tidak ada butir yang dibuat.'
            : "{$count} Pertemuan belum siap dalam jendela peringatan.");

        return self::SUCCESS;
    }
}
