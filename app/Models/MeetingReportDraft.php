<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MeetingReportDraft extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['content' => 'array', 'saved_at' => 'immutable_datetime'];
    }
}
