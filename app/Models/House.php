<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['slug', 'name', 'name_en', 'country', 'website', 'description', 'is_verified', 'created_by'])]
class House extends Model
{
    protected function casts(): array
    {
        return ['is_verified' => 'boolean'];
    }

    public function offers(): HasMany
    {
        return $this->hasMany(OilOffer::class);
    }

    public function codeMatches(): HasMany
    {
        return $this->hasMany(CodeHouseMatch::class);
    }

    public function displayName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === 'en' && $this->name_en ? $this->name_en : $this->name;
    }

    public function url(): string
    {
        return route('houses.show', $this->slug);
    }

    public function averageRating(): float
    {
        return round((float) $this->offers()->where('rating_count', '>', 0)->avg('rating_avg'), 2);
    }
}
