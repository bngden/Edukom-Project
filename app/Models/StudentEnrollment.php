<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use Carbon\CarbonInterface;
use Database\Factories\StudentEnrollmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Keikutsertaan satu siswa pada satu sekolah dan tahun ajaran (AC-ADM-02.10, 02.12).
 * Siswa tercatat untuk satu tahun ajaran penuh, tidak perlu didaftarkan ulang di semester kedua
 * (AC-AD-02.5).
 */
class StudentEnrollment extends Model
{
    /** @use HasFactory<StudentEnrollmentFactory> */
    use HasFactory;

    protected $fillable = [
        'student_id', 'school_id', 'academic_year', 'school_class_id', 'nis',
        'started_on', 'status', 'confirmation_source',
    ];

    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'started_on' => 'immutable_date',
            'withdrawn_on' => 'immutable_date',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }

    /**
     * Riwayat perubahan keikutsertaan: pindah kelas, keluar, kembali ikut (AC-ADM-02.13).
     *
     * @return HasMany<StudentEnrollmentChange, $this>
     */
    public function changes(): HasMany
    {
        return $this->hasMany(StudentEnrollmentChange::class)->orderBy('effective_from')->orderBy('id');
    }

    /**
     * Setiap periode aktif keikutsertaan ini (AC-ADM-02.17).
     *
     * @return HasMany<StudentEnrollmentPeriod, $this>
     */
    public function periods(): HasMany
    {
        return $this->hasMany(StudentEnrollmentPeriod::class)->orderBy('started_on');
    }

    /**
     * Siswa aktif mengikuti pembelajaran pada tanggal tertentu: sudah mulai dan belum berhenti
     * (AC-AD-02.7, AC-ADM-02.15). Dipakai daftar hadir, penilaian, dan rekap.
     *
     * @param  Builder<StudentEnrollment>  $query
     */
    public function scopeActiveOn(Builder $query, CarbonInterface $date): void
    {
        $query->where('started_on', '<=', $date)
            ->where(fn (Builder $q) => $q->whereNull('withdrawn_on')->orWhere('withdrawn_on', '>', $date));
    }

    /**
     * Aktif pada tanggal tertentu, diperiksa tanpa query (dipakai saat model sudah dimuat).
     */
    public function isActiveOn(CarbonInterface $date): bool
    {
        $day = $date->toImmutable()->startOfDay();

        if ($this->started_on->gt($day)) {
            return false;
        }

        return $this->withdrawn_on === null || $this->withdrawn_on->gt($day);
    }
}
