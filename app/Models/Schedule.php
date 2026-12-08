<?php

namespace App\Models;

use App\Enums\ScheduleStatus;
use App\Enums\Semester;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jadwal satu sekolah pada satu semester, disusun dari satu kesepakatan Lengkap (AD-07). Baris kesepakatan menentukan
 * program, kelompok, hari, dan jam mulai; Admin menunjuk tentor per baris.
 */
class Schedule extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'semester' => Semester::class,
            'status' => ScheduleStatus::class,
            'completed_at' => 'immutable_datetime',
            'laptop_check_confirmed_at' => 'immutable_datetime',
            'returned_at' => 'immutable_datetime',
            'published_at' => 'immutable_datetime',
        ];
    }

    public function isDraft(): bool
    {
        return $this->status === ScheduleStatus::Draft;
    }

    public function isReady(): bool
    {
        return $this->status === ScheduleStatus::Ready;
    }

    public function isPublished(): bool
    {
        return $this->status === ScheduleStatus::Published;
    }

    public function periodLabel(): string
    {
        return $this->academic_year.' · '.$this->semester->label();
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<ScheduleAgreement, $this>
     */
    public function agreement(): BelongsTo
    {
        return $this->belongsTo(ScheduleAgreement::class, 'schedule_agreement_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function returner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /**
     * @return HasMany<ScheduleRow, $this>
     */
    public function rows(): HasMany
    {
        return $this->hasMany(ScheduleRow::class);
    }

    /**
     * @return HasMany<Meeting, $this>
     */
    public function meetings(): HasMany
    {
        return $this->hasMany(Meeting::class)->orderBy('date')->orderBy('starts_at');
    }
}
