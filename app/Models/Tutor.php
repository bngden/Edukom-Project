<?php

namespace App\Models;

use App\Domain\Reference\ReferenceUsage;
use App\Domain\Reference\TracksUsage;
use App\Enums\TutorStatus;
use Carbon\CarbonInterface;
use Database\Factories\TutorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Profil tentor (AD-05). Satu identitas tentor dipakai seluruh modul.
 *
 * Status keaktifan tidak disimpan sebagai kolom: status pada suatu tanggal adalah status dari
 * perubahan terakhir yang tanggal berlakunya <= tanggal itu (AC-ADM-05.5).
 */
class Tutor extends Model implements TracksUsage
{
    /** @use HasFactory<TutorFactory> */
    use HasFactory;

    protected $fillable = [
        'code', 'name', 'phone', 'email', 'address', 'latitude', 'longitude',
        'bank_name', 'bank_account_number', 'bank_account_holder',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'invited_at' => 'immutable_datetime',
            'activated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return HasMany<TutorStatusChange, $this>
     */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(TutorStatusChange::class)->orderBy('effective_from')->orderBy('id');
    }

    /**
     * @return HasMany<TutorSchoolDistance, $this>
     */
    public function distances(): HasMany
    {
        return $this->hasMany(TutorSchoolDistance::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Pencarian berdasarkan nama, kode, atau kontak (AC-ADM-05.1).
     *
     * @param  Builder<Tutor>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $like = '%'.addcslashes(trim($term), '%_\\').'%';

        $query->where(fn (Builder $q) => $q
            ->where('name', 'like', $like)
            ->orWhere('code', 'like', $like)
            ->orWhere('phone', 'like', $like)
            ->orWhere('email', 'like', $like));
    }

    /**
     * Status pada tanggal tertentu. Tanpa riwayat perubahan, tentor dianggap aktif.
     *
     * Cuti otomatis berakhir: perubahan Cuti dengan tanggal kembali hanya berlaku sampai
     * sehari sebelum tanggal itu (AC-ADM-05.4).
     */
    public function statusOn(?CarbonInterface $date = null): TutorStatus
    {
        $day = ($date ?? today())->toImmutable()->startOfDay();

        $change = $this->statusChanges
            ->filter(fn (TutorStatusChange $c) => $c->effective_from->lte($day))
            ->last();

        if ($change === null) {
            return TutorStatus::Active;
        }

        return $change->appliesOn($day) ? $change->status : TutorStatus::Active;
    }

    /**
     * Jarak ke satu sekolah dalam km, atau null bila belum ditentukan (KU-01.3).
     */
    public function distanceTo(School $school): ?TutorSchoolDistance
    {
        return $this->distances->firstWhere('school_id', $school->id);
    }

    public function isUsed(): bool
    {
        return $this->usageCount() > 0;
    }

    public function usageCount(): int
    {
        return ReferenceUsage::countsFor(static::class, [$this->id])[$this->id];
    }
}
