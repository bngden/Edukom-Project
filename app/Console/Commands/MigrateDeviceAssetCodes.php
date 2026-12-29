<?php

namespace App\Console\Commands;

use App\Domain\Audit\Audit;
use App\Models\Device;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MigrateDeviceAssetCodes extends Command
{
    protected $signature = 'edukom:ubah-kode-aset {--dry-run}';

    protected $description = 'Ubah kode aset EDK lama sesuai awalan jenisnya';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->info('MODE: DRY-RUN (tidak ada perubahan data)');
        }

        DB::transaction(function () use ($dryRun) {
            $devices = Device::query()
                ->where('asset_code', 'like', 'EDK-%')
                ->with('type')
                ->get();

            if ($devices->isEmpty()) {
                $this->info('Tidak ada kode aset berawalan EDK.');

                return;
            }

            $skipped = 0;
            $migrated = 0;

            foreach ($devices as $device) {
                if (! $device->type?->code_prefix) {
                    $this->warn("Dilewati: {$device->asset_code} (jenis '{$device->type->name}' belum punya awalan)");
                    $skipped++;

                    continue;
                }

                $oldCode = $device->asset_code;
                $newCode = sprintf('%s-%06d', $device->type->code_prefix, $device->id);

                if ($oldCode === $newCode) {
                    continue;
                }

                if (! $dryRun) {
                    $device->asset_code = $newCode;
                    $device->save();

                    Audit::record('device.asset_code_migrated', $device, ['asset_code' => $oldCode], ['asset_code' => $newCode]);
                }

                $this->line("{$oldCode} → {$newCode}");
                $migrated++;
            }

            $this->info("\nHasil: {$migrated} dimigrasikan, {$skipped} dilewati.");
        });

        return self::SUCCESS;
    }
}
