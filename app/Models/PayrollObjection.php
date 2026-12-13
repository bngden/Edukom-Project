<?php

namespace App\Models;

use App\Enums\ObjectionStatus;
use App\Enums\ObjectionSubject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollObjection extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['status' => ObjectionStatus::class, 'subject' => ObjectionSubject::class, 'due_at' => 'immutable_datetime', 'decided_at' => 'immutable_datetime', 'owner_decided_at' => 'immutable_datetime', 'withdrawn_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Tutor, $this> */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
    }

    /** @return BelongsTo<PayrollSlip, $this> */
    public function slip(): BelongsTo
    {
        return $this->belongsTo(PayrollSlip::class, 'payroll_slip_id');
    }

    /** @return BelongsTo<PayrollPeriod, $this> */
    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    /** @return BelongsTo<PayrollPeriod, $this> */
    public function targetPeriod(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'target_period_id');
    }
}
