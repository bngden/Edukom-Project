<?php

namespace App\Jobs;

use App\Domain\Reporting\ReportExports;
use App\Models\ReportExport;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PrepareReportExport implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $exportId) {}

    public function handle(): void
    {
        ReportExports::generate(ReportExport::query()->findOrFail($this->exportId));
    }
}
