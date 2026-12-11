<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class CommunityReview
{
    public const MIN_REPUTATION = 100;

    public function __construct(private readonly Settings $settings) {}

    public function allowed(User $user): bool
    {
        return $user->reputation >= self::MIN_REPUTATION
            && ! $user->isBanned() && ! $user->is_seeded && ! $user->is_community_account && ! $user->is_team
            && $this->settings->on('community_review');
    }

    public function pendingFor(User $user): Builder
    {
        return Report::query()
            ->where('status', Report::STATUS_OPEN)
            ->whereNull('community_reviewed_at')
            ->where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', '!=', $user->id))
            // Only public posts; private notes and oil suggestions stay admin-only.
            ->whereHasMorph('reportable', [Question::class, Answer::class], function (Builder $query, string $type) use ($user): void {
                $query->where('user_id', '!=', $user->id);
                if ($type === Question::class) {
                    $query->published();
                } else {
                    $query->whereHas('question', fn (Builder $thread) => $thread->published()->where('user_id', '!=', $user->id));
                }
            });
    }
}
