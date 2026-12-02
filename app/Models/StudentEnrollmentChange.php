<?php

namespace App\Models;

use App\Enums\EnrollmentChangeType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu perubahan keikutsertaan siswa (AC-ADM-02.13). Riwayat tidak diubah; perubahan baru
 * selalu ditambahkan agar catatan pembelajaran sebelumnya tetap utuh (AC-ADM-02.14).
 */
class StudentEnrollmentChange extends Model
{
    protected $fillable = [
        'student_enrollment_id', 'type', 'effective_from',
        'from_class_id', 'to_class_id', 'reason', 'confirmation_source', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => EnrollmentChangeType::class,
            'effective_from' => 'immutable_date',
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
     * @return BelongsTo<SchoolClass, $this>
     */
    public function fromClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'from_class_id');
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function toClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'to_class_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
