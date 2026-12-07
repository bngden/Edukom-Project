<?php

namespace App\Models;

use App\Enums\CooperationStatus;
use App\Enums\DeviceSource;
use Carbon\CarbonInterface;
use Database\Factories\SchoolCooperationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catatan kerja sama sekolah untuk satu tahun ajaran (AD-01). Catatan lama tidak ditimpa saat
 * tahun ajaran berikutnya ditambahkan (AC-AD-01.6).
 */
class SchoolCooperation extends Model
{
    /** @use HasFactory<SchoolCooperationFactory> */
    use HasFactory;

    protected $fillable = [
        'school_id', 'academic_year', 'start_date', 'end_date', 'device_source', 'document_number', 'note',
    ];

    protected function casts(): array
    {
        return [
            'device_source' => DeviceSource::class,
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
        ];
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return HasMany<SchoolCooperationMou, $this>
     */
    public function mous(): HasMany
    {
        return $this->hasMany(SchoolCooperationMou::class)->orderByDesc('version');
    }

    /**
     * Status dihitung dari tanggal (AC-AD-01.7).
     */
    public function status(?CarbonInterface $on = null): CooperationStatus
    {
        $date = ($on ?? today())->toImmutable()->startOfDay();

        return match (true) {
            $date->lt($this->start_date) => CooperationStatus::Planned,
            $date->gt($this->end_date) => CooperationStatus::Ended,
            default => CooperationStatus::Active,
        };
    }

    /**
     * Penanda MoU Belum Diunggah (AC-AD-01.8). Memakai `mous_count` bila sudah dihitung,
     * relasi `mous` bila sudah dimuat, selain itu satu query exists.
     */
    public function mouMissing(): bool
    {
        if (array_key_exists('mous_count', $this->attributes)) {
            return (int) $this->mous_count === 0;
        }

        return $this->relationLoaded('mous') ? $this->mous->isEmpty() : ! $this->mous()->exists();
    }

    public function periodLabel(): string
    {
        return "Tahun ajaran {$this->academic_year}";
    }
}
