<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['parent_id', 'slug', 'name_ar', 'name_en', 'description_ar', 'description_en', 'icon', 'position', 'is_active'])]
class Section extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('id');
    }

    public function formulas(): HasMany
    {
        return $this->hasMany(Formula::class);
    }

    public function oils(): HasMany
    {
        return $this->hasMany(Oil::class);
    }

    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id')->where('is_active', true)->orderBy('position')->orderBy('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function name(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === 'en' && $this->name_en ? $this->name_en : $this->name_ar;
    }

    public function description(?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();

        return $locale === 'en' && $this->description_en ? $this->description_en : $this->description_ar;
    }

    public function url(): string
    {
        return route('sections.show', $this->slug);
    }

    public function descendantIds(array $visited = []): array
    {
        if (in_array($this->id, $visited, true)) {
            return [];
        }
        $ids = [$this->id];
        $visited[] = $this->id;

        foreach ($this->children->where('is_active', true) as $child) {
            $ids = array_merge($ids, $child->descendantIds($visited));
        }

        return $ids;
    }

    public function path(): array
    {
        $path = [$this];
        $node = $this;

        while ($node->parent) {
            $node = $node->parent;
            array_unshift($path, $node);
        }

        return $path;
    }
}
