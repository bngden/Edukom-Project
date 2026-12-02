<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu kelas dalam cakupan penetapan program, dengan tanggal berlaku dan tanggal dikeluarkan
 * agar perubahan cakupan punya riwayat (AC-ADM-03.6).
 */
class ProgramAssignmentClass extends Model
{
    protected $fillable = ['program_assignment_id', 'school_class_id', 'effective_from', 'removed_from'];

    protected function casts(): array
    {
        return [
            'effective_from' => 'immutable_date',
            'removed_from' => 'immutable_date',
        ];
    }

    /**
     * @return BelongsTo<ProgramAssignment, $this>
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ProgramAssignment::class, 'program_assignment_id');
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }

    /**
     * Tercakup pada tanggal tertentu: sudah berlaku dan belum dikeluarkan.
     */
    public function isActiveOn(CarbonInterface $date): bool
    {
        $day = $date->toImmutable()->startOfDay();

        if ($this->effective_from->gt($day)) {
            return false;
        }

        return $this->removed_from === null || $this->removed_from->gt($day);
    }
}
