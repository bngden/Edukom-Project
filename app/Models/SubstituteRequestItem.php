<?php

namespace App\Models;

use App\Enums\SubstituteItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubstituteRequestItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['status' => SubstituteItemStatus::class, 'responded_at' => 'immutable_datetime'];
    }

    /**
     * @return BelongsTo<SubstituteRequest, $this>
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(SubstituteRequest::class, 'substitute_request_id');
    }

    /**
     * @return BelongsTo<ReplacementCase, $this>
     */
    public function replacementCase(): BelongsTo
    {
        return $this->belongsTo(ReplacementCase::class, 'replacement_case_id');
    }
}
