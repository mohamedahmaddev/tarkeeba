<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Follow;
use App\Models\Formula;
use App\Models\Question;
use App\Models\User;
use App\Notifications\FollowedUserPosted;
use Illuminate\Database\Eloquent\Model;

/**
 * Tells a person's followers when they post something new. Only real accounts
 * are followed, and a person is never notified about their own post.
 */
class FollowerNotifier
{
    public function handle(Model $entity): void
    {
        [$authorId, $kind, $title, $url] = $this->describe($entity);

        if (! $authorId || $title === '' || $url === '') {
            return;
        }

        $followerIds = Follow::query()
            ->where('followed_id', $authorId)
            ->pluck('follower_id');

        if ($followerIds->isEmpty()) {
            return;
        }

        $author = User::query()->find($authorId);
        $actor = $author?->name ?? '';

        foreach ($followerIds as $followerId) {
            if ((int) $followerId === (int) $authorId) {
                continue;
            }

            $follower = User::query()->find($followerId);

            if (! $follower) {
                continue;
            }

            $follower->notify(new FollowedUserPosted($kind, $actor, $title, $url));
        }
    }

    /**
     * @return array{0:int|null,1:string,2:string,3:string}
     */
    private function describe(Model $entity): array
    {
        if ($entity instanceof Question) {
            return [$entity->user_id, 'question', (string) $entity->title, $entity->url()];
        }

        if ($entity instanceof Answer) {
            $question = $entity->question;

            return [
                $entity->user_id,
                'answer',
                (string) ($question?->title ?? ''),
                $question ? $question->url().'#answer-'.$entity->id : '',
            ];
        }

        if ($entity instanceof Formula) {
            return [$entity->user_id, 'formula', (string) $entity->title, $entity->url()];
        }

        return [null, 'question', '', ''];
    }
}
