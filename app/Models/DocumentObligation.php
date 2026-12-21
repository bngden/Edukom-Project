<?php

namespace App\Models;

use App\Enums\ObligationStatus;
use App\Enums\Semester;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentObligation extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['status' => ObligationStatus::class, 'semester' => Semester::class, 'due_date' => 'immutable_date', 'assigned_on' => 'immutable_date', 'cancelled_at' => 'immutable_datetime'];
    }

    /**
     * @return BelongsTo<DocumentType, $this>
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class, 'document_type_id');
    }

    /**
     * @return BelongsTo<Tutor, $this>
     */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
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
     * @return HasMany<DocumentSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(DocumentSubmission::class);
    }
}
