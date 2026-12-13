<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentEntryChange extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array', 'changed_at' => 'immutable_datetime'];
    }
}
