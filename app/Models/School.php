<?php

namespace App\Models;

use App\Domain\Reference\ReferenceUsage;
use App\Domain\Reference\TracksUsage;
use App\Enums\DeviceSource;
use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Profil sekolah mitra (AD-01). Satu sekolah satu profil; riwayat kerja sama disimpan per periode.
 * Sekolah yang sudah dipakai tidak dapat dihapus, hanya dinonaktifkan (AC-AD-01.9).
 */
class School extends Model implements TracksUsage
{
    /** @use HasFactory<SchoolFactory> */
    use HasFactory;

    protected $fillable = [
        'name', 'npsn', 'address', 'regency', 'contact_name', 'contact_phone',
        'latitude', 'longitude', 'geofence_radius_m', 'device_source', 'requires_physical_sheet',
    ];

    protected function casts(): array
    {
        return [
            'device_source' => DeviceSource::class,
            'requires_physical_sheet' => 'boolean',
            'is_active' => 'boolean',
            'geofence_radius_m' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'deactivated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return HasMany<SchoolCooperation, $this>
     */
    public function cooperations(): HasMany
    {
        return $this->hasMany(SchoolCooperation::class)->orderByDesc('start_date');
    }

    /**
     * Kelas milik sekolah ini (AD-02). Nama `classes` juga dipakai scoped route binding
     * untuk parameter `{class}` (Laravel mencari relasi plural camel dari nama parameter).
     *
     * @return HasMany<SchoolClass, $this>
     */
    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class)->orderBy('grade')->orderBy('name');
    }

    /**
     * @return HasMany<EnrollmentForm, $this>
     */
    public function enrollmentForms(): HasMany
    {
        return $this->hasMany(EnrollmentForm::class)->orderByDesc('received_at');
    }

    /**
     * Pencarian untuk mencegah duplikasi (AC-ADM-01.1): nama sekolah, NPSN, kabupaten/kota,
     * atau nomor telepon kontak.
     *
     * @param  Builder<School>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $like = '%'.addcslashes(trim($term), '%_\\').'%';

        $query->where(fn (Builder $q) => $q
            ->where('name', 'like', $like)
            ->orWhere('npsn', 'like', $like)
            ->orWhere('regency', 'like', $like)
            ->orWhere('contact_phone', 'like', $like));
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
