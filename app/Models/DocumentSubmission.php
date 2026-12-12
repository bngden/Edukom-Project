<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DocumentSubmission extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['status' => SubmissionStatus::class, 'submitted_at' => 'immutable_datetime', 'reviewed_at' => 'immutable_datetime'];
    }

    /**
     * @return HasOne<DocumentReview, $this>
     */
    public function review(): HasOne
    {
        return $this->hasOne(DocumentReview::class);
    }

    /**
     * @return BelongsTo<DocumentObligation, $this>
     */
    public function obligation(): BelongsTo
    {
        return $this->belongsTo(DocumentObligation::class, 'document_obligation_id');
    }
}
