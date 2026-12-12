<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PostEdit extends Model
{
    protected $fillable = ['question_id', 'answer_id', 'editor_id', 'reviewer_id', 'status', 'before', 'after', 'summary', 'applied_at'];

    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array', 'applied_at' => 'datetime'];
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function answer(): BelongsTo
    {
        return $this->belongsTo(Answer::class);
    }

    public function post(): Question|Answer|null
    {
        return $this->question_id ? $this->question : $this->answer;
    }
}
