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
    'slug', 'title', 'author_id', 'section_id', 'oil_id', 'accord', 'summary', 'description',
    'language', 'status', 'is_featured', 'is_seeded', 'published_at',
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
            'is_seeded' => 'boolean',
            'published_at' => 'datetime',
            'last_observed_at' => 'datetime',
            'rating_avg' => 'float',
            'rating_count' => 'integer',
            'views' => 'integer',
            'batch_count' => 'integer',
            'observation_count' => 'integer',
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

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class)->orderBy('mixed_on')->orderBy('id');
    }

    public function attributes(): MorphMany
    {
        return $this->morphMany(AttributeValue::class, 'attributable');
    }

    public function sources(): MorphMany
    {
        return $this->morphMany(Source::class, 'sourceable');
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
        return Str::limit(trim(strip_tags((string) ($this->summary ?: $this->description))), $length);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function latestBatch(): ?Batch
    {
        return $this->batches->sortByDesc(fn (Batch $b) => $b->mixed_on ?? $b->created_at)->first();
    }

    public function primaryBatch(): ?Batch
    {
        return $this->batches->first();
    }

    public function saves(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(\App\Models\Save::class, 'saveable');
    }
}
