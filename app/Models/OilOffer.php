<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['oil_id', 'house_id', 'label', 'concentration', 'size_ml', 'price', 'currency', 'url', 'notes', 'created_by', 'is_active'])]
class OilOffer extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'price' => 'float',
            'rating_avg' => 'float',
            'rating_count' => 'integer',
            'size_ml' => 'integer',
        ];
    }

    public function oil(): BelongsTo
    {
        return $this->belongsTo(Oil::class);
    }

    public function house(): BelongsTo
    {
        return $this->belongsTo(House::class);
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }

    public function label(): string
    {
        return $this->label ?: ($this->concentration ?: (string) $this->house?->displayName());
    }

    public function url(): string
    {
        return route('oils.show', $this->oil?->slug).'#offer-'.$this->id;
    }
}
