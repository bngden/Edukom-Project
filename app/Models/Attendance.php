<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['status' => AttendanceStatus::class, 'check_in_at' => 'immutable_datetime', 'check_out_at' => 'immutable_datetime', 'off_schedule' => 'boolean', 'check_in_offline' => 'boolean', 'check_out_offline' => 'boolean', 'corrected' => 'boolean', 'decided_at' => 'immutable_datetime', 'corrected_check_out_at' => 'immutable_datetime',
            'check_in_lat' => 'float', 'check_in_lng' => 'float', 'check_out_lat' => 'float', 'check_out_lng' => 'float'];
    }

    /** @return BelongsTo<Meeting, $this> */
    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    /** @return BelongsTo<Tutor, $this> */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
    }

    /** @return HasMany<AttendanceAttempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(AttendanceAttempt::class, 'meeting_id', 'meeting_id')->whereColumn('attendance_attempts.tutor_id', 'attendances.tutor_id');
    }
}
