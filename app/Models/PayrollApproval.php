<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Persetujuan Owner atas honorarium satu tentor pada satu periode (OW-07.3). Baris dihapus saat persetujuan dibatalkan; jejaknya ada di audit. */
class PayrollApproval extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['decided_at' => 'immutable_datetime'];
    }
}
