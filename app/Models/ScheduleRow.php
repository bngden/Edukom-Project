<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tentor yang ditunjuk untuk satu baris kesepakatan pada satu jadwal (AC-AD-07.3). Pertemuan baris ini diulang
 * setiap pekan; tanggal yang dilewati beserta alasannya disimpan di skipped_dates (AC-AD-07.4).
 */
class ScheduleRow extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['skipped_dates' => 'array'];
    }

    /**
     * @return BelongsTo<Schedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    /**
     * @return BelongsTo<ScheduleAgreementRow, $this>
     */
    public function agreementRow(): BelongsTo
    {
        return $this->belongsTo(ScheduleAgreementRow::class, 'schedule_agreement_row_id');
    }

    /**
     * @return BelongsTo<Tutor, $this>
     */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
    }

    /**
     * @return BelongsTo<Tutor, $this>
     */
    public function secondTutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class, 'second_tutor_id');
    }

    /**
     * @return HasMany<Meeting, $this>
     */
    public function meetings(): HasMany
    {
        return $this->hasMany(Meeting::class)->orderBy('date');
    }

    /**
     * @return list<int>
     */
    public function tutorIds(): array
    {
        return array_values(array_filter([$this->tutor_id, $this->second_tutor_id]));
    }
}
