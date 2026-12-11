<?php

namespace App\Models;

use App\Support\OilAliases;
use App\Support\PerfumeSearchAliases;
use App\Support\SearchText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['slug', 'name', 'name_en', 'section_id', 'origin', 'family', 'description', 'created_by', 'is_published', 'kind', 'inspired_by', 'source_code', 'is_reference'])]
class Oil extends Model
{
    protected $table = 'oils';

    protected static function booted(): void
    {
        static::saving(function (Oil $oil): void {
            // The row's own words plus the English name of every Arabic
            // material it mentions, so «oud» and «musk» reach عود and مسك.
            $oil->search_text = SearchText::normalize(implode(' ', array_filter([
                $oil->name, $oil->name_en, $oil->origin, $oil->cas,
                implode(' ', OilAliases::latinTerms($oil->name.' '.$oil->name_en)),
            ])));
            $oil->search_latin = SearchText::normalize(implode(' ', [
                $oil->name_en, $oil->inspired_by, PerfumeSearchAliases::latinIndex($oil->name),
            ]));
        });
    }

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'rating_avg' => 'float',
            'rating_count' => 'integer',
            'offers_count' => 'integer',
            'formulas_count' => 'integer',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(OilOffer::class);
    }

    public function formulas(): HasMany
    {
        return $this->hasMany(Formula::class);
    }

    public function sources(): MorphMany
    {
        return $this->morphMany(Source::class, 'sourceable');
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function displayName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === 'en' && $this->name_en ? $this->name_en : $this->name;
    }

    public function url(): string
    {
        return route('oils.show', $this->slug);
    }
}
