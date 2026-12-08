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

        // Candidates come from every published question, matched on the folded
        // title, so an old thread is offered the same as a new one. Age never
        // decides whether a repeat is shown.
        $rows = Question::query()
            ->published()
            ->when($excludeId, fn ($query) => $query->whereKeyNot($excludeId))
            ->where(function ($query) use ($terms): void {
                foreach ($terms as $term) {
                    $query->orWhere('search_text', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%');
                }
            })
            ->get(['id', 'slug', 'title', 'answers_count', 'search_text']);

        $total = count($terms);

        // Half the words is not enough on its own: a two-word title would pass
        // on one word, which is how unrelated questions were being offered.
        // Two real words have to match, and short titles have to clear a
        // higher share than long ones.
        $required = max(2, (int) ceil($total / 2));

        $scored = $rows->map(function (Question $question) use ($terms) {
            $haystack = $question->search_text ?: SearchText::normalize($question->title);
            $hits = 0;

            foreach ($terms as $term) {
                if (SearchText::score($term, $haystack) > 0) {
                    $hits++;
                }
            }

            return ['question' => $question, 'score' => (int) round(100 * $hits / count($terms)), 'hits' => $hits];
        });

        return $scored
            ->filter(fn (array $row) => $row['hits'] >= $required)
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
