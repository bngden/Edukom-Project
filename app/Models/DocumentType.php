<?php

namespace App\Models;

use App\Enums\DocumentPeriod;
use App\Enums\DocumentScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentType extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'period' => DocumentPeriod::class, 'scope' => DocumentScope::class, 'criteria' => 'array', 'accepted_extensions' => 'array',
            'is_bonus_requirement' => 'boolean', 'is_active' => 'boolean', 'due_days' => 'integer',
        ];
    }

    /**
     * @return HasMany<DocumentObligation, $this>
     */
    public function obligations(): HasMany
    {
        return $this->hasMany(DocumentObligation::class);
    }
}
