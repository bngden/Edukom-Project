<?php

namespace App\Models;

use App\Enums\Semester;
use App\Enums\Weekday;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Draf jadwal: satu kelompok, satu penetapan program, satu atau dua tentor, jam mulai, dan satu tanggal atau
 * pola mingguan (ADM-08). Diterbitkan sebagai satu kesatuan (AC-ADM-08.10).
 */
class ScheduleDraft extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'semester' => Semester::class,
            'weekday' => Weekday::class,
            'first_date' => 'immutable_date',
            'last_date' => 'immutable_date',
            'skipped_dates' => 'array',
            'published_at' => 'immutable_datetime',
        ];
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isPattern(): bool
    {
        return $this->weekday !== null;
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<ProgramAssignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ProgramAssignment::class, 'program_assignment_id');
    }

    /**
     * @return BelongsTo<LearningGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(LearningGroup::class, 'learning_group_id');
    }

    /**
     * @return BelongsTo<Tutor, $this>
     */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
    }

    /**
     * @return BelongsTo<Tutor, $this>
     */
    public function secondTutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class, 'second_tutor_id');
    }

    /**
     * @return HasMany<Meeting, $this>
     */
    public function meetings(): HasMany
    {
        return $this->hasMany(Meeting::class)->orderBy('date');
    }

    /**
     * @return list<int>
     */
    public function tutorIds(): array
    {
        return array_values(array_filter([$this->tutor_id, $this->second_tutor_id]));
    }
}
