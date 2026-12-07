<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

#[Fillable([
    'slug', 'title', 'author_id', 'section_id', 'oil_id', 'oil_percent', 'alcohol_type',
    'alcohol_percent', 'water_percent', 'additives', 'maceration_days', 'notes', 'status',
    'is_featured', 'published_at',
])]
class Formula extends Model
{
    public const STATUS_PUBLISHED = 'published';

    public const STATUS_PENDING = 'pending';

    public const STATUS_HIDDEN = 'hidden';

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
            'oil_percent' => 'float',
            'alcohol_percent' => 'float',
            'water_percent' => 'float',
            'rating_avg' => 'float',
            'rating_count' => 'integer',
            'views' => 'integer',
            'maceration_days' => 'integer',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function oil(): BelongsTo
    {
        return $this->belongsTo(Oil::class);
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(FormulaIngredient::class)->orderBy('position')->orderBy('id');
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user && $user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('status', self::STATUS_PUBLISHED);

            if ($user) {
                $q->orWhere('author_id', $user->id);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function url(): string
    {
        return route('formulas.show', $this->slug);
    }

    public function excerpt(int $length = 140): string
    {
        return Str::limit(trim(strip_tags((string) $this->notes)), $length);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }
}
