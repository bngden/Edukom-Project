<?php

namespace Database\Seeders;

use App\Enums\DeviceReferenceKind;
use App\Models\DeviceReferenceItem;
use Illuminate\Database\Seeder;

/**
 * Jenis perangkat bawaan (idempoten): Laptop, Charger, Mouse, Keyboard Eksternal. Jenis lain tetap dikelola Admin di AD-34.
 */
class DeviceTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Laptop', 'Charger', 'Mouse', 'Keyboard Eksternal'] as $name) {
            if (DeviceReferenceItem::query()->where('kind', DeviceReferenceKind::DeviceType)->where('name', $name)->exists()) {
                continue;
            }
            DeviceReferenceItem::query()->forceCreate([
                'kind' => DeviceReferenceKind::DeviceType, 'name' => $name, 'is_active' => true,
                'sort_order' => (int) DeviceReferenceItem::query()->where('kind', DeviceReferenceKind::DeviceType)->max('sort_order') + 1,
            ]);
        }
    }
}
