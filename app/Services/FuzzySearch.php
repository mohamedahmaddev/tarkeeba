<?php

namespace App\Services;

use App\Models\Formula;
use App\Models\Question;
use App\Support\SearchText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

/**
 * The second attempt at a search.
 *
 * When the letters someone typed find nothing, the same words are tried again
 * with a letter missing, added or swapped. The question bank and the formula
 * list are small enough to score in PHP, which keeps one search behaviour on
 * sqlite and on Postgres. A search that already found something never reaches
 * this class, so a typo can only add rows, never push good rows out.
 */
class FuzzySearch
{
    /** How many rows may be pulled in before scoring, so a miss stays cheap. */
    private const CANDIDATES = 400;

    /** @return Collection<int, Question> */
    public function questions(string $term, int $limit = 15): Collection
    {
        $words = $this->words($term);

        if ($words === []) {
            return collect();
        }

        $rows = Question::query()
            ->published()
            ->where(fn (Builder $query) => $this->heads($query, $words, ['search_text', 'search_body']))
            ->limit(self::CANDIDATES)
            ->get(['id', 'slug', 'title', 'body', 'user_id', 'answers_count', 'votes_count', 'views', 'created_at', 'last_activity_at', 'search_text', 'search_body', 'search_latin']);

        return $this->rank(
            $rows,
            $words,
            fn (Question $question) => implode(' ', array_filter([
                (string) $question->search_text,
                (string) $question->search_body,
                (string) $question->search_latin,
            ])),
        )->take($limit)->values();
    }

    /** @return Collection<int, Formula> */
    public function formulas(string $term, int $limit = 20): Collection
    {
        $words = $this->words($term);

        if ($words === []) {
            return collect();
        }

        $rows = Formula::query()
            ->published()
            ->limit(self::CANDIDATES)
            ->get(['id', 'slug', 'title', 'accord', 'summary', 'description', 'author_id', 'section_id', 'oil_id', 'rating_avg', 'rating_count', 'views', 'published_at']);

        return $this->rank(
            $rows,
            $words,
            fn (Formula $formula) => SearchText::normalize(implode(' ', array_filter([
                (string) $formula->title,
                (string) $formula->accord,
                (string) $formula->summary,
                (string) $formula->description,
            ]))),
        )->take($limit)->values();
    }

    /**
     * A ranked list as a page, so a filtered listing can show typo results
     * with the same pager it already has.
     *
     * @param  Collection<int, mixed>  $ranked
     */
    public function page(Collection $ranked, int $perPage): ?LengthAwarePaginator
    {
        if ($ranked->isEmpty()) {
            return null;
        }

        $current = (int) Paginator::resolveCurrentPage();
        $items = $ranked->slice(($current - 1) * $perPage, $perPage)->values();

        return new LengthAwarePaginator($items, $ranked->count(), $perPage, $current, [
            'path' => Paginator::resolveCurrentPath(),
            'query' => request()->query(),
        ]);
    }

    /**
     * The query as one group per word. A word is also tried without its
     * leading «ال», and either form may be the one that matches, so the forms
     * are alternatives inside a group rather than separate requirements.
     *
     * @return array<int, array<int, string>>
     */
    private function words(string $term): array
    {
        $groups = [];

        foreach (explode(' ', SearchText::normalize($term)) as $word) {
            if ($word === '' || mb_strlen($word) < 3) {
                continue;
            }

            $variants = [$word];

            if (str_starts_with($word, 'ال') && mb_strlen($word) > 3) {
                $variants[] = mb_substr($word, 2);
            }

            $groups[] = $variants;
        }

        return $groups;
    }

    /**
     * @param  array<int, array<int, string>>  $words
     * @param  array<int, string>  $columns
     */
    private function heads(Builder $query, array $words, array $columns): void
    {
        foreach ($words as $variants) {
            $head = '%'.str_replace(['%', '_'], ['\%', '\_'], mb_substr($variants[0], 0, 2)).'%';

            $query->orWhere(function (Builder $inner) use ($columns, $head): void {
                foreach ($columns as $column) {
                    $inner->orWhere($column, 'like', $head);
                }
            });
        }
    }

    /**
     * @param  Collection<int, mixed>  $rows
     * @param  array<int, array<int, string>>  $words
     * @param  callable(mixed): string  $haystack
     * @return Collection<int, mixed>
     */
    private function rank(Collection $rows, array $words, callable $haystack): Collection
    {
        return $rows
            ->map(function ($row) use ($words, $haystack): ?array {
                $text = $haystack($row);
                $total = 0;

                foreach ($words as $variants) {
                    $best = 0;

                    foreach ($variants as $variant) {
                        $best = max($best, SearchText::score($variant, $text));
                    }

                    if ($best === 0) {
                        return null;
                    }

                    $total += $best;
                }

                return ['row' => $row, 'score' => $total];
            })
            ->filter()
            ->sortByDesc('score')
            ->pluck('row')
            ->values();
    }
}
