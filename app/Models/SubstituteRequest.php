<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubstituteRequest extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['status' => 'string', 'expires_at' => 'immutable_datetime', 'responded_at' => 'immutable_datetime'];
    }

    /**
     * @return BelongsTo<Tutor, $this>
     */
    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Tutor::class, 'candidate_tutor_id');
    }

    /**
     * @return BelongsTo<Tutor, $this>
     */
    public function originalTutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class, 'original_tutor_id');
    }

    /**
     * @return HasMany<SubstituteRequestItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(SubstituteRequestItem::class);
    }
}
