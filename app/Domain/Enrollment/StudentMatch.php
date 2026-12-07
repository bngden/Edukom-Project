<?php

namespace App\Domain\Enrollment;

use App\Enums\StudentHoldReason;
use App\Enums\StudentMatchResult;
use App\Models\Student;
use App\Models\StudentEnrollment;

/**
 * Hasil pencocokan satu baris data siswa (AC-AD-02.3, 02.4). Nilai, bukan model.
 */
readonly class StudentMatch
{
    private function __construct(
        public StudentMatchResult $result,
        public ?Student $student = null,
        public ?StudentHoldReason $holdReason = null,
        public ?StudentEnrollment $enrollment = null,
    ) {}

    public static function matched(Student $student): self
    {
        return new self(StudentMatchResult::Matched, $student);
    }

    public static function new(): self
    {
        return new self(StudentMatchResult::New);
    }

    public static function held(StudentHoldReason $reason, ?Student $student = null, ?StudentEnrollment $enrollment = null): self
    {
        return new self(StudentMatchResult::Held, $student, $reason, $enrollment);
    }

    public static function rejected(StudentHoldReason $reason, Student $student): self
    {
        return new self(StudentMatchResult::Rejected, $student, $reason);
    }

    public static function alreadyEnrolled(Student $student, StudentEnrollment $enrollment): self
    {
        return new self(StudentMatchResult::AlreadyEnrolled, $student, null, $enrollment);
    }

    /**
     * Baris ini perlu keputusan Admin sebelum dapat diproses.
     */
    public function isHeld(): bool
    {
        return $this->result === StudentMatchResult::Held;
    }

    /**
     * Baris belum tersimpan: ditahan untuk diputuskan atau ditolak.
     */
    public function needsAttention(): bool
    {
        return $this->result->isProblem();
    }

    /**
     * Admin boleh memilih "Simpan sebagai siswa baru" hanya untuk kemungkinan ganda (nama + kelas sama).
     * NISN yang sudah terdaftar tidak boleh dipakai siswa baru (AC-AD-02.3).
     */
    public function allowsNewStudent(): bool
    {
        return $this->holdReason === StudentHoldReason::PossibleDuplicate;
    }

    /**
     * Pesan untuk Admin: alasan ditahan beserta siswa yang bertabrakan.
     */
    public function message(): string
    {
        if (! $this->needsAttention()) {
            return $this->result->label();
        }

        $message = $this->holdReason->label().': '.$this->holdReason->explanation();

        if ($this->student !== null) {
            $message .= ' Siswa terkait: '.$this->student->name;

            if (filled($this->student->nisn)) {
                $message .= ' (NISN '.$this->student->nisn.')';
            }
        }

        if ($this->enrollment !== null && $this->enrollment->relationLoaded('schoolClass')) {
            $message .= ' Kelas saat ini: '.$this->enrollment->schoolClass->name.'.';
        }

        return $message;
    }
}
