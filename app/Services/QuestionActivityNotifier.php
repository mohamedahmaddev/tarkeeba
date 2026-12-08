<?php

namespace App\Services;

use App\Models\Answer;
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

        $author->notify(new QuestionAnswered(
            (string) ($answer->user?->name ?? ''),
            (string) $question->title,
            $question->url().'#answer-'.$answer->id,
        ));
    }
}
