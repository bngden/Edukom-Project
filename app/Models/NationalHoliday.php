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

    protected $fillable = ['date', 'name'];

    protected function casts(): array
    {
        return ['date' => 'immutable_date'];
    }
}
