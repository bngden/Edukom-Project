<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Nilai teori/praktik per siswa, tentor, modul, dan pekan (satu sumber untuk menu Siswa dan Laporan pertemuan). */
class StudentScore extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['week_start' => 'immutable_date'];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
