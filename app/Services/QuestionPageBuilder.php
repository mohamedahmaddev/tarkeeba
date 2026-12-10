<?php

namespace App\Services;

use App\Models\Question;
use Illuminate\Http\Request;

/**
 * Everything the question page shows: the answers split from the site's own
 * safety answers, the related questions, the viewer's votes and permissions,
 * the duplicate candidates, and the structured data search engines read.
 */
class QuestionPageBuilder
{
    public function __construct(
        private readonly VoteService $votes,
        private readonly QuestionDuplicates $duplicates,
    ) {}

    /** @return array<string, mixed> */
    public function viewData(Request $request, Question $question): array
    {
        $question->load(['user.badges', 'tags', 'formula', 'alcoholBrand', 'alcoholType', 'comments.user', 'comments.replies.user', 'duplicateOf', 'acceptedFormula']);

        $allAnswers = $question->orderedAnswers();
        $answers = $allAnswers->where('is_safety', false)->values();
        $safetyAnswers = $allAnswers->where('is_safety', true)->values();
        $viewer = $request->user();

        $related = Question::query()
            ->published()
            ->whereKeyNot($question->id)
            ->whereHas('tags', fn ($tag) => $tag->whereIn('tags.id', $question->tags->pluck('id')))
            ->orderByDesc('votes_count')
            ->limit(5)
            ->get();

        return [
            'question' => $question,
            'answers' => $answers,
            'safetyAnswers' => $safetyAnswers,
            'related' => $related,
            'myQuestionVote' => $this->votes->myVote($viewer, $question),
            'myAnswerVotes' => $answers->mapWithKeys(fn ($answer) => [$answer->id => $this->votes->myVote($viewer, $answer)]),
            'canAccept' => $viewer && ((int) $viewer->id === (int) $question->user_id || $viewer->isAdmin()),
            'canClose' => $viewer && ((int) $viewer->id === (int) $question->user_id || $viewer->isAdmin()),
            'duplicateCandidates' => $question->isDuplicate() ? collect() : $this->duplicates->forQuestion($question),
            'seo' => [
                'type' => 'article',
                'title' => $question->title,
                'description' => $question->excerpt(155),
                'jsonld' => [$this->structuredData($question, $answers)],
            ],
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \App\Models\Answer>  $answers
     * @return array<string, mixed>
     */
    private function structuredData(Question $question, $answers): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'QAPage',
            'mainEntity' => [
                '@type' => 'Question',
                'name' => $question->title,
                'text' => $question->excerpt(400),
                'dateCreated' => $question->created_at?->toIso8601String(),
                'author' => ['@type' => 'Person', 'name' => $question->user?->name],
                'answerCount' => $answers->count(),
                'upvoteCount' => $question->votes_count,
                'acceptedAnswer' => ($accepted = $answers->firstWhere('is_accepted', true)) ? [
                    '@type' => 'Answer',
                    'text' => $accepted->excerpt(600),
                    'dateCreated' => $accepted->created_at?->toIso8601String(),
                    'upvoteCount' => $accepted->votes_count,
                    'author' => ['@type' => 'Person', 'name' => $accepted->user?->name],
                ] : null,
                'suggestedAnswer' => $answers->where('is_accepted', false)->take(5)->map(fn ($answer) => [
                    '@type' => 'Answer',
                    'text' => $answer->excerpt(400),
                    'dateCreated' => $answer->created_at?->toIso8601String(),
                    'upvoteCount' => $answer->votes_count,
                    'author' => ['@type' => 'Person', 'name' => $answer->user?->name],
                ])->values()->all(),
            ],
        ];
    }
}
