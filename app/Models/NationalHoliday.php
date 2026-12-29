<?php

namespace App\Models;

use Database\Factories\NationalHolidayFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Libur nasional; otomatis berlaku untuk seluruh sekolah (AC-ADM-07.2).
 */
class NationalHoliday extends Model
{
    /** @use HasFactory<NationalHolidayFactory> */
    use HasFactory;

    protected $fillable = ['date', 'name', 'type', 'external_id', 'synced_at'];

    public const TYPES = ['nasional' => 'Libur nasional', 'keagamaan' => 'Hari keagamaan', 'cuti_bersama' => 'Cuti bersama'];

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? self::TYPES['nasional'];
    }

    protected function casts(): array
    {
        return ['date' => 'immutable_date', 'synced_at' => 'datetime'];
    }
}
