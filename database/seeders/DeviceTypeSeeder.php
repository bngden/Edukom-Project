<?php

namespace Database\Seeders;

use App\Enums\DeviceReferenceKind;
use App\Models\DeviceReferenceItem;
use Illuminate\Database\Seeder;

/**
 * Jenis perangkat bawaan (idempoten): Laptop, Charger, Mouse, Keyboard Eksternal. Jenis lain tetap dikelola Admin di AD-34.
 * Mengisi code_prefix sesuai jenis, tidak menimpa yang sudah diisi Admin.
 */
class DeviceTypeSeeder extends Seeder
{
    private const PREFIXES = [
        'Laptop' => 'LAP',
        'Charger' => 'CHG',
        'Mouse' => 'MSE',
        'Keyboard Eksternal' => 'KBD',
    ];

    public function run(): void
    {
        foreach (self::PREFIXES as $name => $prefix) {
            $item = DeviceReferenceItem::query()
                ->where('kind', DeviceReferenceKind::DeviceType)
                ->where('name', $name)
                ->first();

            if ($item === null) {
                // Jenis belum ada, buat baru
                DeviceReferenceItem::query()->forceCreate([
                    'kind' => DeviceReferenceKind::DeviceType,
                    'name' => $name,
                    'code_prefix' => $prefix,
                    'is_active' => true,
                    'sort_order' => (int) DeviceReferenceItem::query()
                        ->where('kind', DeviceReferenceKind::DeviceType)
                        ->max('sort_order') + 1,
                ]);
            } elseif ($item->code_prefix === null) {
                // Jenis ada tetapi awalannya kosong, periksa apakah awalan sudah dipakai jenis lain
                $conflict = DeviceReferenceItem::query()
                    ->where('kind', DeviceReferenceKind::DeviceType)
                    ->where('code_prefix', $prefix)
                    ->where('id', '!=', $item->id)
                    ->exists();

                if ($conflict) {
                    $this->command->warn("Awalan '$prefix' sudah dipakai jenis lain, dilewati: $name");
                } else {
                    $item->forceFill(['code_prefix' => $prefix])->save();
                }
            }
        }
    }
}
