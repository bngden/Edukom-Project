<?php

namespace App\Console\Commands;

use App\Domain\FollowUp\FollowUpSync;
use Illuminate\Console\Command;

class SyncFollowUps extends Command
{
    protected $signature = 'edukom:sync-follow-ups';

    protected $description = 'Selaraskan Daftar Tindak Lanjut dengan siswa belum ditempatkan, target Pertemuan, pengingat tanggal, dan Kasus Penggantian (AD-15)';

    public function handle(): int
    {
        foreach (FollowUpSync::run() as $type => $count) {
            $this->info("{$type}: {$count} butir terbuka");
        }

        return self::SUCCESS;
    }
}
