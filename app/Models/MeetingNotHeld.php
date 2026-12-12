<?php

namespace App\Models;

use App\Enums\NotHeldCategory;
use Illuminate\Database\Eloquent\Model;

class MeetingNotHeld extends Model
{
    public $timestamps = false;

    protected $table = 'meeting_not_held';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['category' => NotHeldCategory::class, 'recorded_at' => 'immutable_datetime'];
    }
}
