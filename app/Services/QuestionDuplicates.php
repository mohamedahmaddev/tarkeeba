<?php

namespace App\Services;

use App\Models\Question;
use App\Support\SearchText;
use Illuminate\Support\Collection;

/**
 * Finds the thread a new question is repeating. The same ten perfume questions
 * come back to the groups in different words, so a title is compared by its
 * meaningful words rather than by its exact letters.
 */
class QuestionDuplicates
{
    public function __construct(private readonly int $limit = 5) {}

    /** @return Collection<int, array{question: Question, score: int}> */
    public function forTitle(string $title, ?int $excludeId = null): Collection
    {
        $terms = array_values(array_filter(
            SearchText::terms($title),
            fn (string $term) => mb_strlen($term) >= 3
        ));

        if ($terms === []) {
            return collect();
        }

        $rows = Question::query()
            ->published()
            ->when($excludeId, fn ($query) => $query->whereKeyNot($excludeId))
            ->orderByDesc('last_activity_at')
            ->limit(400)
            ->get(['id', 'slug', 'title', 'answers_count']);

        $scored = $rows->map(function (Question $question) use ($terms) {
            $haystack = SearchText::normalize($question->title);
            $hits = 0;

            foreach ($terms as $term) {
                if (SearchText::score($term, $haystack) > 0) {
                    $hits++;
                }
            }

            return ['question' => $question, 'score' => (int) round(100 * $hits / count($terms))];
        });

        return $scored
            ->filter(fn (array $row) => $row['score'] >= 50)
            ->sortByDesc('score')
            ->take($this->limit)
            ->values();
    }

    /** @return Collection<int, array{question: Question, score: int}> */
    public function forQuestion(Question $question): Collection
    {
        return $this->forTitle($question->title, $question->id);
    }
}
