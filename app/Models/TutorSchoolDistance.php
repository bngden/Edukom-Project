<?php

namespace App\Models;

use App\Enums\DistanceSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jarak domisili tentor ke satu sekolah dalam km (KU-01). Disimpan bersama tanggal
 * penentuannya; alamat domisili tidak ditampilkan ke pengguna selain Admin (AC-ADM-05.3).
 */
class TutorSchoolDistance extends Model
{
    protected $fillable = ['tutor_id', 'school_id', 'km', 'source', 'note', 'determined_on', 'created_by'];

    protected function casts(): array
    {
        return [
            'source' => DistanceSource::class,
            'km' => 'decimal:1',
            'determined_on' => 'immutable_date',
        ];
    }

    /**
     * @return BelongsTo<Tutor, $this>
     */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function label(): string
    {
        return str_replace('.', ',', (string) $this->km).' km';
    }
}
