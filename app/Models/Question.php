<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use App\Support\SearchText;
use App\Support\PerfumeSearchAliases;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

class Question extends Model
{
    /** The perfume variables the ask form asks for, in the order they are shown. */
    public const DETAIL_KEYS = [
        'oil', 'house', 'code', 'alcohol', 'alcohol_strength',
        'ratio', 'aging_days', 'storage', 'outcome',
    ];

    protected $fillable = [
        'user_id', 'title', 'slug', 'body', 'formula_id', 'views',
        'votes_count', 'answers_count', 'accepted_answer_id', 'is_seeded',
        'status', 'last_activity_at', 'duplicate_of_id', 'accepted_formula_id', 'details',
        'asked_by', 'source_url', 'source_label', 'source_platform', 'published_at',
        'licence', 'wording', 'import_key', 'import_batch', 'import_note',
        'alcohol_brand_id', 'alcohol_type_id',
    ];

    protected function casts(): array
    {
        return [
            'is_seeded' => 'boolean',
            'views' => 'integer',
            'votes_count' => 'integer',
            'answers_count' => 'integer',
            'last_activity_at' => 'datetime',
            'details' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function formula(): BelongsTo
    {
        return $this->belongsTo(Formula::class);
    }

    public function alcoholBrand(): BelongsTo
    {
        return $this->belongsTo(AlcoholBrand::class);
    }

    public function alcoholType(): BelongsTo
    {
        return $this->belongsTo(AlcoholType::class);
    }

    /** The alcohol entry this question is about, when it is about one. */
    public function alcoholSubject(): AlcoholBrand|AlcoholType|null
    {
        return $this->alcoholBrand ?? $this->alcoholType;
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    public function acceptedAnswer(): BelongsTo
    {
        return $this->belongsTo(Answer::class, 'accepted_answer_id');
    }

    /** The older thread this one was closed as a repeat of. */
    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of_id');
    }

    public function duplicates(): HasMany
    {
        return $this->hasMany(self::class, 'duplicate_of_id');
    }

    /** The formula the accepted answer carried when it was accepted. */
    public function acceptedFormula(): BelongsTo
    {
        return $this->belongsTo(Formula::class, 'accepted_formula_id');
    }

    public function isDuplicate(): bool
    {
        return $this->duplicate_of_id !== null;
    }

    public function detail(string $key): ?string
    {
        $value = $this->details[$key] ?? null;

        return $value === null || $value === '' ? null : (string) $value;
    }

    public function hasDetails(): bool
    {
        return ! empty(array_filter((array) $this->details, fn ($value) => $value !== null && $value !== ''));
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function votes(): MorphMany
    {
        return $this->morphMany(Vote::class, 'votable');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function url(): string
    {
        return route('questions.show', $this->slug);
    }

    public function excerpt(int $limit = 180): string
    {
        // The card shows the question itself. The editorial note that some
        // threads carry in a later paragraph belongs on the thread page.
        $first = preg_split("/\n\s*\n/u", trim((string) $this->body))[0] ?? '';

        return Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($first))), $limit);
    }

    /** Answers with the accepted one first, then by score. */
    public function orderedAnswers()
    {
        return $this->answers()
            ->with(['user.badges', 'formula', 'comments.user'])
            ->orderByDesc('is_accepted')
            ->orderByDesc('votes_count')
            ->orderBy('id')
            ->get();
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->oldest();
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'question_follows')->withTimestamps();
    }

    public function saves(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(\App\Models\Save::class, 'saveable');
    }

    public function scopeMatchingText(\Illuminate\Database\Eloquent\Builder $query, string $term, bool $includeAnswers = false): void
    {
        $plain = SearchText::normalize($term);
        $query->where(function ($inner) use ($term, $plain, $includeAnswers) {
            $literal = '%'.mb_strtolower($term).'%';
            if ($plain !== '') {
                $like = '%'.$plain.'%';
                $inner->where('search_text', 'like', $like)
                    ->orWhere('search_body', 'like', $like)
                    ->orWhere('search_latin', 'like', $like);
            } else {
                $inner->whereRaw('lower(title) like ?', [$literal])->orWhereRaw('lower(body) like ?', [$literal]);
            }
            if ($includeAnswers) {
                $inner->orWhereHas('answers', fn ($answers) => $answers->whereRaw('lower(body) like ?', [$literal]));
            }
        });
    }

    protected static function booted(): void
    {
        // The folded title the duplicate check searches on. Kept in step with
        // the title on every save so a rename cannot leave a stale copy.
        static::saving(function (Question $question): void {
            if ($question->isDirty(['title', 'body'])) {
                $question->search_text = SearchText::normalize($question->title);
                $question->search_body = SearchText::normalize($question->body);
                $question->search_latin = PerfumeSearchAliases::latinIndex($question->title, $question->body);
            }
        });
    }
}
