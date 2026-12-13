<?php

namespace App\Models;

use App\Enums\CorrectionKind;
use App\Enums\CorrectionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceCorrection extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['kind' => CorrectionKind::class, 'status' => CorrectionStatus::class, 'school_sheet_attached' => 'boolean', 'corrected_check_out_at' => 'immutable_datetime',
            'decided_at' => 'immutable_datetime', 'withdrawn_at' => 'immutable_datetime', 'evidence_first_at' => 'immutable_datetime', 'submitted_at' => 'immutable_datetime'];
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

    /** @return BelongsTo<Attendance, $this> */
    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }
}
