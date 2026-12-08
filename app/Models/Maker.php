<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['slug', 'name', 'name_en', 'kind', 'area_slug', 'founded', 'website', 'bio', 'known_for', 'sources', 'is_verified', 'is_seeded'])]
class Maker extends Model
{
    protected function casts(): array
    {
        return [
            'sources' => 'array',
            'is_verified' => 'boolean',
            'group_mentions' => 'integer',
            'is_seeded' => 'boolean',
        ];
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(MakerReview::class);
    }

    public function averageRating(): ?float
    {
        $avg = $this->reviews()->avg('rating');

        return $avg === null ? null : round((float) $avg, 1);
    }

    public function url(): string
    {
        return route('makers.show', $this->slug);
    }
}
