<?php

namespace App\Models;

use App\Enums\Semester;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Rencana sesi satu sekolah per semester (AC-ADM-04.9, 04.11). Menyimpan masukan dan hasil; tidak membentuk jadwal.
 */
class SessionPlan extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['semester' => Semester::class, 'inputs' => 'array', 'result' => 'array'];
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
