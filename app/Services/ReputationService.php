<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Formula;
use App\Models\Question;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Reputation is earned from real activity only: published formulas, the
 * ratings other people gave those formulas, and reviews the member wrote.
 */
class ReputationService
{
    public function recalculate(User $user): void
    {
        $published = Formula::query()
            ->where('author_id', $user->id)
            ->where('status', Formula::STATUS_PUBLISHED)
            ->get(['id', 'rating_avg', 'rating_count']);

        $ratingsSum = 0;
        $ratingsCount = 0;

        foreach ($published as $formula) {
            $ratingsSum += (float) $formula->rating_avg * (int) $formula->rating_count;
            $ratingsCount += (int) $formula->rating_count;
        }

        $reviewsWritten = Review::query()
            ->where('user_id', $user->id)
            ->where('status', Review::STATUS_PUBLISHED)
            ->count();

        $observations = $user->observations()->where('is_seeded', false)->count();
        $batches = $user->batches()->where('is_seeded', false)->count();
        $sourcesAdded = \App\Models\Source::query()
            ->where('sourceable_type', 'batch')
            ->whereIn('sourceable_id', $user->batches()->select('id'))
            ->where('is_seeded', false)
            ->count();

        $oilsCreated = $user->oils()->count();
        $offersCreated = $user->offers()->count();

        // Q&A: votes on the questions and answers this member wrote, and the
        // answers other people marked as the one that solved it.
        $questionVoteScore = (int) DB::table('votes')
            ->join('questions', 'questions.id', '=', 'votes.votable_id')
            ->where('votes.votable_type', (new Question)->getMorphClass())
            ->where('questions.user_id', $user->id)
            ->sum(DB::raw('case when votes.value > 0 then 5 else -2 end'));

        $answerVoteScore = (int) DB::table('votes')
            ->join('answers', 'answers.id', '=', 'votes.votable_id')
            ->where('votes.votable_type', (new Answer)->getMorphClass())
            ->where('answers.user_id', $user->id)
            ->sum(DB::raw('case when votes.value > 0 then 10 else -2 end'));

        $questionsAsked = Question::query()->where('user_id', $user->id)->count();
        $answersWritten = Answer::query()->where('user_id', $user->id)->count();
        $acceptedAnswers = Answer::query()->where('user_id', $user->id)->where('is_accepted', true)->count();

        $reputation = (int) round(
            $published->count() * 10
            + $batches * 6
            + $observations * 3
            + $sourcesAdded * 4
            + $ratingsSum * 3
            + $reviewsWritten * 2
            + $oilsCreated * 5
            + $offersCreated * 2
            + $questionVoteScore
            + $answerVoteScore
            + $questionsAsked * 2
            + $answersWritten * 3
            + $acceptedAnswers * 15
        );

        $user->forceFill([
            'reputation' => max(0, $reputation),
            'formulas_count' => $published->count(),
            'reviews_count' => $reviewsWritten,
            'rating_count' => $ratingsCount,
            'rating_avg' => $ratingsCount > 0 ? round($ratingsSum / $ratingsCount, 2) : 0,
            'questions_count' => $questionsAsked,
            'answers_count' => $answersWritten,
            'accepted_answers_count' => $acceptedAnswers,
        ])->save();
    }
}
