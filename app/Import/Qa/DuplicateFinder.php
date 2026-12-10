<?php

namespace App\Import\Qa;

use App\Models\Question;
use App\Services\QuestionDuplicates;
use App\Support\SearchText;

/**
 * Whether a record is already on the site, and whether it repeats another
 * record in the same batch. Two posts asking the same thing would publish the
 * same thread twice, so the match is by key, by post link, then by wording.
 */
class DuplicateFinder
{
    public function __construct(
        private readonly ImportReport $report,
        private readonly QuestionDuplicates $duplicates,
    ) {}

    /**
     * The question this record belongs to, if it is already here: the same key,
     * then the same post link (one post is one question, even when the wording
     * changed), then nearly the same title from the same source.
     *
     * @param  array<string, mixed>  $clean
     */
    public function findExisting(array $clean): ?Question
    {
        $existing = Question::query()->where('import_key', $this->questionKey($clean))->first();

        if ($existing === null) {
            $existing = Question::query()
                ->where('source_url', $clean['source_url'])
                ->orderBy('id')
                ->first();

            if ($existing !== null) {
                $this->report->adoptedByUrl++;
            }
        }

        return $existing ?? $this->matchReworded($clean);
    }

    /**
     * @param  array<string, mixed>  $clean
     */
    public function noteNearby(int $index, array $clean): void
    {
        $near = $this->duplicates->forTitle($clean['title']);

        if ($near->isNotEmpty()) {
            $this->report->problem(sprintf(
                'record %d: close to the published question «%s» (%s)',
                $index,
                $near->first()['question']->title,
                $near->first()['question']->slug
            ));
        }
    }

    public function questionKey(array $clean): string
    {
        return hash('sha256', SearchText::normalize($clean['source_url']).'|'.SearchText::normalize($clean['title']));
    }

    public function answerKey(string $questionKey, string $body): string
    {
        return hash('sha256', $questionKey.'|'.SearchText::normalize($body));
    }

    public function repeatInBatch(string $title, string $body, array $seen): ?int
    {
        $terms = array_values(array_filter(
            SearchText::terms($title),
            fn (string $term) => mb_strlen($term) >= 3
        ));

        $bodyTerms = array_values(array_filter(
            SearchText::terms($body),
            fn (string $term) => mb_strlen($term) >= 3
        ));

        if ($terms === []) {
            return null;
        }

        $required = max(2, (int) ceil(count($terms) / 2));

        foreach ($seen as $index => $other) {
            $haystack = SearchText::normalize($other['title']);
            $hits = 0;

            foreach ($terms as $term) {
                if (SearchText::score($term, $haystack) > 0) {
                    $hits++;
                }
            }

            if ($hits < $required || (int) round(100 * $hits / count($terms)) < 60) {
                continue;
            }

            if ($bodyTerms === []) {
                return $index;
            }

            $bodyHaystack = SearchText::normalize($other['body']);
            $bodyHits = 0;

            foreach ($bodyTerms as $term) {
                if (SearchText::score($term, $bodyHaystack) > 0) {
                    $bodyHits++;
                }
            }

            if ((int) round(100 * $bodyHits / count($bodyTerms)) >= 50) {
                return $index;
            }
        }

        return null;
    }

    private function matchReworded(array $clean): ?Question
    {
        $target = SearchText::normalize($clean['title']);
        $best = null;
        $bestScore = 0.0;

        $candidates = Question::query()
            ->where('source_url', $clean['source_url'])
            ->get(['id', 'title', 'import_key']);

        foreach ($candidates as $candidate) {
            similar_text($target, SearchText::normalize($candidate->title), $percent);

            if ($percent > $bestScore) {
                $best = $candidate;
                $bestScore = $percent;
            }
        }

        return $bestScore >= 85.0 ? Question::query()->find($best->id) : null;
    }
}
