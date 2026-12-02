<?php

namespace App\Models;

use App\Enums\ProgramAssignmentStatus;
use App\Enums\Semester;
use Carbon\CarbonInterface;
use Database\Factories\ProgramAssignmentFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Penetapan satu program katalog pada satu sekolah dan semester (AD-03). Satu penetapan dipakai
 * bersama seluruh peserta, tanpa salinan per siswa (AC-ADM-03.4).
 */
class ProgramAssignment extends Model
{
    /** @use HasFactory<ProgramAssignmentFactory> */
    use HasFactory;

    protected $fillable = ['program_id', 'school_id', 'academic_year', 'semester', 'coordination_note'];

    protected function casts(): array
    {
        return ['semester' => Semester::class];
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Seluruh baris cakupan, termasuk yang sudah dikeluarkan (untuk riwayat).
     *
     * @return HasMany<ProgramAssignmentClass, $this>
     */
    public function coverage(): HasMany
    {
        return $this->hasMany(ProgramAssignmentClass::class)->orderBy('effective_from');
    }

    /**
     * Kelas yang tercakup pada tanggal tertentu (AC-ADM-03.6: cakupan punya tanggal berlaku).
     *
     * @return Collection<int, SchoolClass>
     */
    public function classesOn(?CarbonInterface $date = null): mixed
    {
        $day = ($date ?? today())->toImmutable()->startOfDay();

        return $this->coverage
            ->filter(fn (ProgramAssignmentClass $c) => $c->isActiveOn($day))
            ->map(fn (ProgramAssignmentClass $c) => $c->schoolClass)
            ->filter()
            ->values();
    }

    /**
     * Incomplete selama belum ada kelas dalam cakupan (AC-ADM-03.3).
     */
    public function status(?CarbonInterface $date = null): ProgramAssignmentStatus
    {
        return $this->classesOn($date)->isEmpty()
            ? ProgramAssignmentStatus::Incomplete
            : ProgramAssignmentStatus::Ready;
    }

    public function periodLabel(): string
    {
        return $this->academic_year.' · '.$this->semester->label();
    }
}
