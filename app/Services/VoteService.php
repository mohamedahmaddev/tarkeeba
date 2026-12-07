<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * One account, one vote per post, and it can be changed or undone but never
 * stacked. Seeded sample accounts cannot vote at all, so a sample score can
 * never be mistaken for a real one.
 */
class VoteService
{
    public function __construct(
        private readonly ReputationService $reputation,
        private readonly BadgeService $badges,
    ) {}

    /**
     * @return array{value:int,count:int}
     */
    public function cast(User $user, Model $votable, int $value): array
    {
        if (! in_array($value, [1, -1], true)) {
            throw ValidationException::withMessages(['vote' => __('qa.errors.bad_value')]);
        }

        if ($user->is_seeded) {
            throw ValidationException::withMessages(['vote' => __('qa.errors.seeded_account')]);
        }

        if ((int) $votable->user_id === (int) $user->id) {
            throw ValidationException::withMessages(['vote' => __('qa.errors.self_vote')]);
        }

        $type = $votable->getMorphClass();
        $existing = Vote::query()
            ->where('user_id', $user->id)
            ->where('votable_type', $type)
            ->where('votable_id', $votable->getKey())
            ->first();

        if ($existing && $existing->value === $value) {
            $existing->delete();
        } elseif ($existing) {
            $existing->update(['value' => $value]);
        } else {
            Vote::create([
                'user_id' => $user->id,
                'votable_type' => $type,
                'votable_id' => $votable->getKey(),
                'value' => $value,
            ]);
        }

        $votable->forceFill(['votes_count' => (int) $votable->votes()->sum('value')])->save();

        $author = $votable->user;
        if ($author) {
            $this->reputation->recalculate($author);
            $this->badges->evaluate($author);
        }

        $mine = Vote::query()
            ->where('user_id', $user->id)
            ->where('votable_type', $type)
            ->where('votable_id', $votable->getKey())
            ->value('value');

        return ['value' => (int) ($mine ?? 0), 'count' => (int) $votable->votes_count];
    }

    public function myVote(?User $user, Model $votable): int
    {
        if (! $user) {
            return 0;
        }

        return (int) Vote::query()
            ->where('user_id', $user->id)
            ->where('votable_type', $votable->getMorphClass())
            ->where('votable_id', $votable->getKey())
            ->value('value');
    }
}
