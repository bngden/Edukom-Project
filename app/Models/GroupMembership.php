<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Keanggotaan siswa pada kelompok dengan tanggal berlaku (AC-ADM-04.7). Baris ditutup (ended_on), tidak dihapus.
 * effective_from kosong hanya selama pembagian masih draf.
 */
class GroupMembership extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['effective_from' => 'immutable_date', 'ended_on' => 'immutable_date'];
    }

    /**
     * Berlaku pada tanggal: mulai ≤ tanggal < berhenti. Tanpa tanggal (draf) = belum ditutup.
     */
    public static function applyActiveOn(Builder $query, ?CarbonInterface $date): void
    {
        if ($date === null) {
            $query->whereNull('ended_on');

            return;
        }

        $day = $date->toDateString();
        $query->where(fn (Builder $q) => $q->whereNull('effective_from')->orWhere('effective_from', '<=', $day))
            ->where(fn (Builder $q) => $q->whereNull('ended_on')->orWhere('ended_on', '>', $day));
    }

    /**
     * @return BelongsTo<LearningGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(LearningGroup::class, 'learning_group_id');
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
