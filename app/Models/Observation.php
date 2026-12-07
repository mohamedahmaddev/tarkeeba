<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'batch_id', 'author_id', 'observed_at', 'days_after_mix', 'longevity_hours', 'projection', 'sillage',
    'colour', 'cloudiness', 'sediment', 'stains', 'skin_reaction', 'would_repeat', 'verdict', 'is_seeded',
])]
class Observation extends Model
{
    protected function casts(): array
    {
        return [
            'observed_at' => 'date',
            'longevity_hours' => 'float',
            'projection' => 'integer',
            'sillage' => 'integer',
            'sediment' => 'boolean',
            'stains' => 'boolean',
            'would_repeat' => 'boolean',
            'is_seeded' => 'boolean',
            'days_after_mix' => 'integer',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function attributes(): MorphMany
    {
        return $this->morphMany(AttributeValue::class, 'attributable');
    }
}
