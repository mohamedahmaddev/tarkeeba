<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class Comment extends Model
{
    protected $fillable = ['user_id', 'body', 'is_seeded'];

    protected function casts(): array
    {
        return ['is_seeded' => 'boolean'];
    }

    public function commentable(): MorphTo
    {
        return $this->morphTo();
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

    public function excerpt(int $limit = 160): string
    {
        return Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $this->body))), $limit);
    }
}
