<?php

namespace App\Models;

use Database\Factories\EnrollmentFormFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Formulir peserta dari sekolah (AC-ADM-02.1). Formulir perbaikan merujuk formulir lama dan
 * formulir lama tetap tersimpan (AC-ADM-02.2).
 */
class EnrollmentForm extends Model
{
    /** @use HasFactory<EnrollmentFormFactory> */
    use HasFactory;

    protected $fillable = [
        'school_id', 'academic_year', 'received_at', 'supersedes_id',
        'file_path', 'original_name', 'reference', 'note', 'created_by',
    ];

    protected function casts(): array
    {
        return ['received_at' => 'immutable_date'];
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Formulir yang diperbaiki oleh formulir ini.
     *
     * @return BelongsTo<EnrollmentForm, $this>
     */
    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supersedes_id');
    }

    /**
     * @return HasMany<EnrollmentForm, $this>
     */
    public function corrections(): HasMany
    {
        return $this->hasMany(self::class, 'supersedes_id');
    }

    /**
     * @return BelongsToMany<SchoolClass, $this>
     */
    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'enrollment_form_classes', 'enrollment_form_id', 'school_class_id')
            ->orderBy('grade')
            ->orderBy('name');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isCorrection(): bool
    {
        return $this->supersedes_id !== null;
    }
}
