<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\QuestionFollow;
use App\Models\User;
use App\Notifications\QuestionAnswered;

/**
 * Tells the person who asked a question when somebody answers it.
 * Seeded content is skipped, and nobody is notified about their own answer.
 */
class QuestionActivityNotifier
{
    public function answerPosted(Answer $answer): void
    {
        if (app()->runningInConsole()) {
            return;
        }

        $question = $answer->question;

        if (! $question || ! $answer->user_id || (int) $question->user_id === (int) $answer->user_id) {
            return;
        }

        $author = User::query()->find($question->user_id);

        if (! $author || $author->isBanned()) {
            return;
        }

        $actor = (string) ($answer->user?->name ?? '');
        $title = (string) $question->title;
        $url = $question->url().'#answer-'.$answer->id;

        $author->notify(new QuestionAnswered($actor, $title, $url));

        $watchers = QuestionFollow::query()
            ->where('question_id', $question->id)
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->reject(fn (int $id) => $id === (int) $question->user_id || $id === (int) $answer->user_id);

        foreach ($watchers as $watcherId) {
            User::query()->find($watcherId)?->notify(new QuestionAnswered($actor, $title, $url, 'followed_question'));
        }
    }
}
