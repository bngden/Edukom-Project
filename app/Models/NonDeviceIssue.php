<?php

namespace App\Models;

use App\Enums\NonDeviceIssueCategory;
use App\Enums\NonDeviceIssueStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kendala nonperangkat (AD-10): sekolah tutup, listrik atau jaringan, atau lainnya. Penyesuaian jadwal akibat kendala
 * dilakukan lewat AD-09, bukan dari sini.
 */
class NonDeviceIssue extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'category' => NonDeviceIssueCategory::class,
            'status' => NonDeviceIssueStatus::class,
            'resolved_at' => 'immutable_datetime',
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
     * @return BelongsToMany<Meeting, $this>
     */
    public function meetings(): BelongsToMany
    {
        return $this->belongsToMany(Meeting::class, 'non_device_issue_meetings')->orderBy('meetings.date');
    }

    /**
     * @return HasMany<NonDeviceIssueUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(NonDeviceIssueUpdate::class)->orderBy('id');
    }

    public function isResolved(): bool
    {
        return $this->status === NonDeviceIssueStatus::Resolved;
    }
}
