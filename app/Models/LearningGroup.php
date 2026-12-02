<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kelompok belajar dalam satu pembagian (AD-04).
 */
class LearningGroup extends Model
{
    protected $fillable = ['group_division_id', 'name', 'sort_order'];

    /**
     * @return BelongsTo<GroupDivision, $this>
     */
    public function division(): BelongsTo
    {
        return $this->belongsTo(GroupDivision::class, 'group_division_id');
    }

    /**
     * @return HasMany<GroupMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(GroupMembership::class);
    }

    /**
     * Keanggotaan yang berlaku pada tanggal tertentu; null = berlaku untuk pembagian draf.
     *
     * @return HasMany<GroupMembership, $this>
     */
    public function membersOn(?CarbonInterface $date): HasMany
    {
        return $this->memberships()->where(fn (Builder $q) => GroupMembership::applyActiveOn($q, $date));
    }
}
