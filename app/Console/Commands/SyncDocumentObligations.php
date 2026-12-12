<?php

namespace App\Console\Commands;

use App\Domain\Administration\DocumentObligations;
use Illuminate\Console\Command;

class SyncDocumentObligations extends Command
{
    protected $signature = 'edukom:sync-obligations';

    protected $description = 'Bentuk kewajiban dokumen tentor dari Penugasan Sah (AD-11); aman dijalankan berulang';

    public function handle(): int
    {
        $this->info(DocumentObligations::sync().' kewajiban baru dibentuk.');

        return self::SUCCESS;
    }
}
