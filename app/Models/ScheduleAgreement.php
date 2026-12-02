<?php

namespace App\Models;

use App\Enums\Semester;
use Database\Factories\ScheduleAgreementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Kesepakatan hari dan jam pembelajaran dengan sekolah (AC-ADM-07.1). Revisi dibuat sebagai
 * kesepakatan baru yang merujuk kesepakatan lama (supersedes_id); yang lama tetap tersimpan.
 */
class ScheduleAgreement extends Model
{
    /** @use HasFactory<ScheduleAgreementFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['semester' => Semester::class, 'agreed_on' => 'immutable_date'];
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return HasMany<ScheduleAgreementSlot, $this>
     */
    public function slots(): HasMany
    {
        return $this->hasMany(ScheduleAgreementSlot::class)->orderBy('weekday')->orderBy('starts_at');
    }

    /**
     * @return BelongsToMany<SchoolClass, $this>
     */
    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'schedule_agreement_classes', 'schedule_agreement_id', 'school_class_id')
            ->orderBy('grade')
            ->orderBy('name');
    }

    /**
     * @return BelongsTo<ScheduleAgreement, $this>
     */
    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supersedes_id');
    }

    /**
     * Kesepakatan yang menggantikan kesepakatan ini, bila ada.
     *
     * @return HasOne<ScheduleAgreement, $this>
     */
    public function supersededBy(): HasOne
    {
        return $this->hasOne(self::class, 'supersedes_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function periodLabel(): string
    {
        return $this->academic_year.' · '.$this->semester->label();
    }
}
