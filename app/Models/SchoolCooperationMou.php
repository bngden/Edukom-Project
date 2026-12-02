<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu versi berkas MoU milik catatan kerja sama (AC-AD-01.7). Versi lama tidak ditimpa dan tetap
 * dapat dibuka, karena itu berkas MoU tidak ikut pembersihan masa simpan.
 */
class SchoolCooperationMou extends Model
{
    protected $fillable = ['school_cooperation_id', 'version', 'file_path', 'original_name', 'note', 'uploaded_by'];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }

    /**
     * @return BelongsTo<SchoolCooperation, $this>
     */
    public function cooperation(): BelongsTo
    {
        return $this->belongsTo(SchoolCooperation::class, 'school_cooperation_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
