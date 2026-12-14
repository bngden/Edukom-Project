<?php

namespace App\Models;

use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MeetingReport extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['status' => ReportStatus::class, 'is_late' => 'boolean', 'no_attendance' => 'boolean', 'snapshot' => 'array', 'submitted_at' => 'immutable_datetime', 'reopened_at' => 'immutable_datetime'];
    }

    /**
     * @return BelongsTo<Meeting, $this>
     */
    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    /**
     * @return BelongsTo<Tutor, $this>
     */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reopener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopened_by');
    }

    /**
     * @return HasOne<MeetingReportReview, $this>
     */
    public function review(): HasOne
    {
        return $this->hasOne(MeetingReportReview::class);
    }
}
