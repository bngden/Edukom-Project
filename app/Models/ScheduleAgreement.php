<?php

namespace App\Models;

use App\Enums\AgreementStatus;
use App\Enums\Semester;
use Database\Factories\ScheduleAgreementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Kesepakatan jadwal dari blangko sekolah (AC-AD-06.4). Status Lengkap/Belum Lengkap dihitung dari isinya
 * (AC-AD-06.8). Perubahan atas kesepakatan Lengkap dibuat sebagai kesepakatan baru yang merujuk yang lama
 * (supersedes_id); yang lama tetap tersimpan (AC-AD-06.9).
 */
class ScheduleAgreement extends Model
{
    /** @use HasFactory<ScheduleAgreementFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'semester' => Semester::class,
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'agreed_on' => 'immutable_date',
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
     * @return HasMany<ScheduleAgreementRow, $this>
     */
    public function rows(): HasMany
    {
        return $this->hasMany(ScheduleAgreementRow::class)->orderBy('weekday')->orderBy('starts_at')->orderBy('id');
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
     * Jadwal yang disusun dari kesepakatan ini (AD-07), bila ada.
     *
     * @return HasOne<Schedule, $this>
     */
    public function schedule(): HasOne
    {
        return $this->hasOne(Schedule::class);
    }

    /**
     * Kesepakatan terkunci bila jadwalnya sudah Siap Terbit atau Terbit (D13).
     */
    public function isScheduleLocked(): bool
    {
        $schedule = $this->relationLoaded('schedule') ? $this->schedule : $this->schedule()->first(['id', 'schedule_agreement_id', 'status']);

        return $schedule !== null && ! $schedule->isDraft();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Data blangko yang wajib terisi agar kesepakatan Lengkap (AC-AD-06.4), selain baris jadwal.
     */
    public const REQUIRED_FIELDS = [
        'starts_on' => 'tanggal mulai pelaksanaan',
        'ends_on' => 'tanggal akhir pelaksanaan',
        'agreed_on' => 'tanggal kesepakatan',
        'school_representative' => 'perwakilan sekolah',
        'edukom_representative' => 'perwakilan Edukom',
        'blanko_path' => 'berkas blangko',
    ];

    /**
     * Data yang masih kosong (label). Baris jadwal dihitung dari relasi rows bila sudah dimuat.
     *
     * @return list<string>
     */
    public function missingFields(): array
    {
        $missing = [];

        foreach (self::REQUIRED_FIELDS as $field => $label) {
            if (blank($this->getAttribute($field))) {
                $missing[] = $label;
            }
        }

        $rowCount = $this->relationLoaded('rows') ? $this->rows->count() : ($this->rows_count ?? $this->rows()->count());

        if ($rowCount === 0) {
            $missing[] = 'baris jadwal';
        }

        return $missing;
    }

    public function status(): AgreementStatus
    {
        return $this->missingFields() === [] ? AgreementStatus::Complete : AgreementStatus::Incomplete;
    }

    public function isComplete(): bool
    {
        return $this->status() === AgreementStatus::Complete;
    }

    public function periodLabel(): string
    {
        return $this->academic_year.' · '.$this->semester->label();
    }
}
