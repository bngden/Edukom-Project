<?php

namespace App\Models;

use App\Domain\Reference\ReferenceUsage;
use App\Domain\Reference\TracksUsage;
use Database\Factories\ProgramFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Katalog program pembelajaran (AD-03). Program dipilih dari katalog, tidak diketik ulang.
 * Program yang sudah dipakai hanya dapat dinonaktifkan (AC-ADM-03.1).
 */
class Program extends Model implements TracksUsage
{
    /** @use HasFactory<ProgramFactory> */
    use HasFactory;

    protected $fillable = ['code', 'name', 'min_grade', 'max_grade', 'planned_meetings'];

    protected function casts(): array
    {
        return [
            'min_grade' => 'integer',
            'max_grade' => 'integer',
            'planned_meetings' => 'integer',
            'is_active' => 'boolean',
            'deactivated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return HasMany<ProgramAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(ProgramAssignment::class);
    }

    /**
     * Tingkat kelas termasuk sasaran program ini.
     */
    public function coversGrade(int $grade): bool
    {
        return $grade >= $this->min_grade && $grade <= $this->max_grade;
    }

    public function gradeLabel(): string
    {
        return $this->min_grade === $this->max_grade
            ? 'Kelas '.$this->min_grade
            : "Kelas {$this->min_grade}–{$this->max_grade}";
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
