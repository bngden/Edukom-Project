<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu periode aktif keikutsertaan (AC-ADM-02.17): siswa yang keluar lalu kembali memakai
 * keikutsertaan yang sama, sehingga periode aktifnya bisa lebih dari satu.
 */
class StudentEnrollmentPeriod extends Model
{
    protected $fillable = ['student_enrollment_id', 'started_on', 'ended_on'];

    protected function casts(): array
    {
        return [
            'started_on' => 'immutable_date',
            'ended_on' => 'immutable_date',
        ];
    }

    /**
     * @return BelongsTo<StudentEnrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    /**
     * Periode ini mencakup tanggal tersebut (akhir eksklusif, sama seperti withdrawn_on).
     */
    public function covers(CarbonInterface $date): bool
    {
        $day = $date->toImmutable()->startOfDay();

        if ($this->started_on->gt($day)) {
            return false;
        }

        return $this->ended_on === null || $this->ended_on->gt($day);
    }
}
