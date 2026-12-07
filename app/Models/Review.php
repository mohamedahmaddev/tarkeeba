<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['user_id', 'reviewable_type', 'reviewable_id', 'rating', 'title', 'body', 'status'])]
class Review extends Model
{
    public const STATUS_PUBLISHED = 'published';

    public const STATUS_HIDDEN = 'hidden';

    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function targetLabel(): string
    {
        $target = $this->reviewable;

        return match (true) {
            $target instanceof Oil => $target->displayName(),
            $target instanceof OilOffer => $target->label(),
            $target instanceof Formula => $target->title,
            default => '',
        };
    }

    public function targetUrl(): string
    {
        $target = $this->reviewable;

        return match (true) {
            $target instanceof Oil => $target->url(),
            $target instanceof OilOffer => $target->oil?->url() ?? '/',
            $target instanceof Formula => $target->url(),
            default => '/',
        };
    }
}
