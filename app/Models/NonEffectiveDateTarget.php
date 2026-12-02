<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu sasaran cakupan tanggal tidak efektif: tingkat (grade) atau kelas tertentu.
 */
class NonEffectiveDateTarget extends Model
{
    public $timestamps = false;

    protected $fillable = ['non_effective_date_id', 'grade', 'school_class_id'];

    protected function casts(): array
    {
        return ['grade' => 'integer'];
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }
}
