<?php

namespace App\Services;

use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DuplicateBallots
{
    public const QUORUM = 3;

    public function __construct(private readonly Settings $settings, private readonly CommunityReview $review) {}

    public function allowed(?User $member, Question $question): bool
    {
        return $member && $member->id !== $question->user_id && $question->status === 'published'
            && $this->review->allowed($member) && $this->settings->on('duplicate_ballots');
    }

    public function hasBallot(User $member, Question $question): bool
    {
        return DB::table('duplicate_ballots')->where('question_id', $question->id)
            ->where('member_id', $member->id)->where('round', $question->duplicate_round)->exists();
    }

    public function cast(User $member, Question $question, string $action, ?string $slug): bool
    {
        $canonicalId = $action === 'close' ? Question::query()->published()->where('slug', $slug)->value('id') : null;
        abort_if($action === 'close' && (! $canonicalId || $canonicalId === $question->id), 422);

        return DB::transaction(function () use ($member, $question, $action, $canonicalId): bool {
            // Lock both threads in id order so crossing close votes cannot form a cycle.
            $locked = Question::query()->whereKey(array_filter([$question->id, $canonicalId]))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $thread = $locked->get($question->id);
            abort_unless($thread && $this->allowed($member, $thread), 403);
            abort_unless($thread->isDuplicate() === ($action === 'reopen'), 409);
            if ($canonicalId) {
                $canonical = $locked->get($canonicalId);
                abort_unless($canonical && $canonical->status === 'published' && ! $canonical->isDuplicate() && ! $thread->duplicates()->exists(), 422);
            }

            if ($this->hasBallot($member, $thread)) {
                return false;
            }
            DB::table('duplicate_ballots')->insert([
                'question_id' => $thread->id, 'member_id' => $member->id, 'canonical_id' => $canonicalId,
                'round' => $thread->duplicate_round, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $eligible = DB::table('duplicate_ballots')->join('users', 'users.id', '=', 'duplicate_ballots.member_id')
                ->where('question_id', $thread->id)->where('round', $thread->duplicate_round)
                ->where('canonical_id', $canonicalId)->where('users.reputation', '>=', CommunityReview::MIN_REPUTATION)
                ->whereNull('users.banned_at')->where('users.is_seeded', false)->where('users.is_team', false)
                ->where('users.is_community_account', false)->count();
            if ($eligible < self::QUORUM) {
                return false;
            }
            $this->setDuplicate($thread, $canonicalId);

            return true;
        }, 3);
    }

    public function override(Question $question, ?int $canonicalId): bool
    {
        return DB::transaction(function () use ($question, $canonicalId): bool {
            $locked = Question::query()->whereKey(array_filter([$question->id, $canonicalId]))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $thread = $locked->get($question->id);
            $canonical = $canonicalId ? $locked->get($canonicalId) : null;
            if (! $thread || $thread->status !== 'published' || ($canonicalId && (
                ! $canonical || $canonical->id === $thread->id || $canonical->status !== 'published'
                || $canonical->isDuplicate() || $thread->duplicates()->exists()
            ))) {
                return false;
            }
            $this->setDuplicate($thread, $canonicalId);

            return true;
        }, 3);
    }

    private function setDuplicate(Question $thread, ?int $canonicalId): void
    {
        if ($thread->duplicate_of_id !== $canonicalId) {
            $thread->forceFill(['duplicate_of_id' => $canonicalId, 'duplicate_round' => $thread->duplicate_round + 1])->save();
        }
    }
}
