<?php

namespace App\Models;

use App\Domain\Grouping\GroupMath;
use App\Enums\GroupDivisionStatus;
use Database\Factories\GroupDivisionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pembagian kelompok satu cakupan: satu kelas atau gabungan kelas bertingkat sama (ADM-04).
 */
class GroupDivision extends Model
{
    /** @use HasFactory<GroupDivisionFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'grade' => 'integer',
            'laptops_per_group' => 'integer',
            'students_per_laptop' => 'integer',
            'max_members' => 'integer',
            'status' => GroupDivisionStatus::class,
            'finalized_on' => 'immutable_date',
            'finalized_at' => 'immutable_datetime',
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
     * @return BelongsToMany<SchoolClass, $this>
     */
    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'group_division_classes', 'group_division_id', 'school_class_id')
            ->orderBy('name');
    }

    /**
     * @return HasMany<LearningGroup, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(LearningGroup::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Kapasitas kelompok C = min(L × S, B) (AC-ADM-04.2).
     */
    public function capacity(): int
    {
        return GroupMath::capacity($this->laptops_per_group, $this->students_per_laptop, $this->max_members);
    }

    public function isFinal(): bool
    {
        return $this->status === GroupDivisionStatus::Final;
    }

    public function scopeLabel(): string
    {
        return $this->classes->pluck('name')->map(fn ($n) => 'Kelas '.$n)->join(', ');
    }
}
