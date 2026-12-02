<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tentor pada satu Pertemuan. Saat terbit menjadi Penugasan Sah (AC-ADM-08.11).
 */
class MeetingTutor extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['availability_unconfirmed' => 'boolean', 'is_valid_assignment' => 'boolean', 'position' => 'integer'];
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
}
