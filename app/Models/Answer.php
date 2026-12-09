<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

class Answer extends Model
{
    protected $fillable = [
        'question_id', 'user_id', 'body', 'formula_id', 'is_accepted', 'votes_count', 'is_seeded',
        'author_name', 'author_role', 'author_is_alias', 'source_url', 'licence', 'wording', 'import_key',
        'is_safety',
    ];

    protected function casts(): array
    {
        return [
            'is_accepted' => 'boolean',
            'is_seeded' => 'boolean',
            'is_safety' => 'boolean',
            'author_is_alias' => 'boolean',
            'votes_count' => 'integer',
        ];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function formula(): BelongsTo
    {
        return $this->belongsTo(Formula::class);
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->oldest();
    }

    public function votes(): MorphMany
    {
        return $this->morphMany(Vote::class, 'votable');
    }

    public function url(): string
    {
        return $this->question->url().'#answer-'.$this->id;
    }

    public function excerpt(int $limit = 200): string
    {
        return Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $this->body))), $limit);
    }
}
