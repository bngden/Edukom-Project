<?php

namespace App\Models;

use App\Domain\Calendar\ClockTime;
use App\Enums\MeetingCancelCategory;
use App\Enums\MeetingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pertemuan (id_pertemuan): satu sesi satu kelompok pada satu tanggal dan jam, dibentuk dari baris jadwal (AD-07).
 */
class Meeting extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'status' => MeetingStatus::class,
            'published_at' => 'immutable_datetime',
            'cancel_category' => MeetingCancelCategory::class,
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Schedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    /**
     * @return BelongsTo<ScheduleRow, $this>
     */
    public function row(): BelongsTo
    {
        return $this->belongsTo(ScheduleRow::class, 'schedule_row_id');
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<LearningGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(LearningGroup::class, 'learning_group_id');
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * @return HasMany<MeetingReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(MeetingReport::class);
    }

    /**
     * @return HasMany<MeetingTutor, $this>
     */
    public function tutors(): HasMany
    {
        return $this->hasMany(MeetingTutor::class)->orderBy('position');
    }

    /**
     * Riwayat penjadwalan ulang, terbaru dulu (AC-AD-09.1).
     *
     * @return HasMany<MeetingReschedule, $this>
     */
    public function reschedules(): HasMany
    {
        return $this->hasMany(MeetingReschedule::class)->orderByDesc('rescheduled_at')->orderByDesc('id');
    }

    /**
     * Koreksi status kesiapan (AD-10), terlama dulu.
     *
     * @return HasMany<MeetingReadinessCorrection, $this>
     */
    public function readinessCorrections(): HasMany
    {
        return $this->hasMany(MeetingReadinessCorrection::class)->orderBy('id');
    }

    public function isCancelled(): bool
    {
        return $this->status === MeetingStatus::Cancelled;
    }

    public function startMinutes(): int
    {
        return ClockTime::toMinutes($this->starts_at);
    }

    public function endMinutes(): int
    {
        return ClockTime::toMinutes($this->ends_at);
    }

    public function timeLabel(): string
    {
        return ClockTime::format($this->starts_at).'–'.ClockTime::format($this->ends_at);
    }
}
