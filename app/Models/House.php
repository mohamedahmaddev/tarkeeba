<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['slug', 'name', 'name_en', 'kind', 'country', 'area', 'address', 'stocks', 'website', 'description', 'source_note', 'source_url', 'source_kind', 'is_verified', 'created_by'])]
class House extends Model
{
    public const KIND_CLONE = 'clone_house';

    public const KIND_COMPOUND = 'compound';

    public const KIND_SHOP = 'shop';

    public const KIND_SUPPLIER = 'supplier';

    /** The record came from a post in the members' group. */
    public const SOURCE_GROUP = 'group';

    /** The record came from a public web listing or the shop's own page. */
    public const SOURCE_WEB = 'web';

    public const KIND_UNCLEAR = 'unclear';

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

    /**
     * A short label for what this house actually is. Compound makers and shops
     * are labelled so nobody reads them as a local oil house.
     */
    public function kindLabel(): ?string
    {
        $key = 'site.house.kind.'.$this->kind;

        return $this->kind && __($key) !== $key ? __($key) : null;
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
