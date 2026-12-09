<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class Comment extends Model
{
    protected $fillable = ['user_id', 'body', 'is_seeded', 'parent_id'];

    protected function casts(): array
    {
        return ['is_seeded' => 'boolean'];
    }

    public function commentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->oldest();
    }

    public function isReply(): bool
    {
        return $this->parent_id !== null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The question this comment hangs under, whether it sits on the question or on one of its answers. */
    public function question(): ?Question
    {
        $parent = $this->commentable;

        return $parent instanceof Answer ? $parent->question : ($parent instanceof Question ? $parent : null);
    }

    /** Where the thread this comment sits in lives, anchored on its comments block. */
    public function subjectUrl(): string
    {
        $parent = $this->commentable;

        if ($parent instanceof Answer) {
            return $parent->question->url().'#comments';
        }

        if ($parent instanceof Question) {
            return $parent->url().'#comments';
        }

        if ($parent === null) {
            return '/';
        }

        return $parent->url().'#comments-'.$parent->getMorphClass().'-'.$parent->getKey();
    }

    public function excerpt(int $limit = 160): string
    {
        return Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $this->body))), $limit);
    }
}
