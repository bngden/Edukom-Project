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
 * Profil sekolah mitra (AD-01). Satu sekolah satu profil; riwayat kerja sama disimpan per tahun ajaran.
 * Sekolah yang sudah dipakai tidak dapat dihapus, hanya dinonaktifkan (AC-AD-01.12).
 */
class School extends Model implements TracksUsage
{
    /** @use HasFactory<SchoolFactory> */
    use HasFactory;

    protected $fillable = [
        'name', 'npsn', 'address', 'regency', 'contact_phone', 'pic_name',
        'latitude', 'longitude', 'geofence_radius_m', 'requires_physical_sheet',
    ];

    protected function casts(): array
    {
        return [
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
     * Sumber perangkat dari catatan kerja sama tahun ajaran tersebut (AC-AD-01.5, AC-AD-01.10).
     * Bila satu tahun ajaran punya beberapa catatan, yang dipakai catatan yang mulai paling akhir.
     * Null bila sekolah belum punya kerja sama pada tahun ajaran itu.
     */
    public function deviceSourceFor(string $academicYear): ?DeviceSource
    {
        return $this->cooperations()->where('academic_year', $academicYear)->first(['device_source'])?->device_source;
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
     * Pencarian sebelum mencatat sekolah baru (AC-AD-01.1): NPSN sama persis dengan yang diketik,
     * atau nama mengandung kata yang diketik.
     *
     * @param  Builder<School>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $term = trim($term);
        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(fn (Builder $q) => $q
            ->where('npsn', $term)
            ->orWhere('name', 'like', $like));
    }

    /**
     * Sembunyikan data uji (nama diawali "UJI ", misal "UJI Katalon") dari daftar bawaan.
     * Data tidak dihapus; Admin dapat menampilkannya lewat saklar "tampilkan data uji".
     */
    public function scopeWithoutTestData(Builder $query): void
    {
        $query->where('name', 'not like', 'UJI %');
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
