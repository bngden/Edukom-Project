<?php

namespace App\Models;

use App\Domain\Reference\ReferenceUsage;
use App\Domain\Reference\TracksUsage;
use App\Enums\DeviceReferenceKind;
use Illuminate\Database\Eloquent\Model;

/**
 * Butir daftar rujukan perangkat (AD-34). Butir yang sudah dipakai tidak dapat dihapus, hanya dinonaktifkan.
 */
class DeviceReferenceItem extends Model implements TracksUsage
{
    protected $fillable = ['kind', 'name', 'sort_order'];

    protected function casts(): array
    {
        return [
            'kind' => DeviceReferenceKind::class,
            'is_active' => 'boolean',
            'is_damage' => 'boolean',
            'sort_order' => 'integer',
            'deactivated_at' => 'immutable_datetime',
        ];
    }

    public function isUsed(): bool
    {
        return $this->usageCount() > 0;
    }

    public function usageCount(): int
    {
        return ReferenceUsage::countsFor(static::class, [$this->id])[$this->id];
    }
}
