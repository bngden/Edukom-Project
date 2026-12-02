<?php

namespace App\Models;

use App\Enums\CooperationStatus;
use App\Enums\SemesterScope;
use Carbon\CarbonInterface;
use Database\Factories\SchoolCooperationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catatan kerja sama sekolah untuk satu periode (AD-01). Catatan lama tidak ditimpa saat
 * periode berikutnya ditambahkan (AC-AD-01.5).
 */
class SchoolCooperation extends Model
{
    /** @use HasFactory<SchoolCooperationFactory> */
    use HasFactory;

    protected $fillable = [
        'school_id', 'academic_year', 'semester_scope', 'start_date', 'end_date', 'pic_name', 'pic_phone',
    ];

    protected function casts(): array
    {
        return [
            'semester_scope' => SemesterScope::class,
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return HasMany<SchoolCooperationMou, $this>
     */
    public function mous(): HasMany
    {
        return $this->hasMany(SchoolCooperationMou::class)->orderByDesc('version');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Status dihitung dari tanggal; pembatalan menang atas perhitungan tanggal (AC-AD-01.6).
     */
    public function status(?CarbonInterface $on = null): CooperationStatus
    {
        if ($this->cancelled_at !== null) {
            return CooperationStatus::Cancelled;
        }

        $date = ($on ?? today())->toImmutable()->startOfDay();

        return match (true) {
            $date->lt($this->start_date) => CooperationStatus::Planned,
            $date->gt($this->end_date) => CooperationStatus::Ended,
            default => CooperationStatus::Active,
        };
    }

    public function periodLabel(): string
    {
        return "{$this->academic_year} · {$this->semester_scope->label()}";
    }
}
