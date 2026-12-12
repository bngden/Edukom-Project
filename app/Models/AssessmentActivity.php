<?php

namespace App\Models;

use App\Enums\AssessmentKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentActivity extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['kind' => AssessmentKind::class, 'date_from' => 'immutable_date', 'date_to' => 'immutable_date', 'is_required' => 'boolean', 'is_active' => 'boolean', 'deactivated_at' => 'immutable_datetime'];
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * @return BelongsToMany<Meeting, $this>
     */
    public function meetings(): BelongsToMany
    {
        return $this->belongsToMany(Meeting::class, 'assessment_activity_meetings');
    }

    /**
     * @return HasMany<AssessmentEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(AssessmentEntry::class);
    }
}
