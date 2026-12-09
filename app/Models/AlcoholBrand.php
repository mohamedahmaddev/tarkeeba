<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class AlcoholBrand extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_seeded' => 'boolean',
            'position' => 'integer',
            'rating_avg' => 'float',
            'rating_count' => 'integer',
        ];
    }

    public function summary(): string
    {
        return __('site.alcohol.brands.entry_summary', [
            'strength' => $this->strength ?: __('site.alcohol.brands.unknown'),
        ]);
    }

    public function name(): string
    {
        return (string) $this->name_ar;
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->oldest();
    }

    public function url(): string
    {
        return route('alcohols.brand', $this->slug ?: $this->getKey());
    }
}
