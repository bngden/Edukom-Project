<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceIssueReportEvent extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['occurred_at' => 'immutable_datetime'];
    }
}
