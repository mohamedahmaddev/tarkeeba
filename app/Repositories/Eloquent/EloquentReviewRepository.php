<?php

namespace App\Repositories\Eloquent;

use App\Models\Review;
use App\Models\User;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class EloquentReviewRepository implements ReviewRepositoryInterface
{
    public function forTarget(Model $target, int $limit = 20): Collection
    {
        return Review::query()->published()
            ->where('reviewable_type', $target->getMorphClass())
            ->where('reviewable_id', $target->getKey())
            ->with('user')
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function recent(int $limit = 6): Collection
    {
        return Review::query()->published()
            ->with(['user', 'reviewable'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function receivedBy(User $user, int $limit = 10): Collection
    {
        return Review::query()->published()
            ->where('reviewable_type', 'formula')
            ->whereIn('reviewable_id', $user->formulas()->select('id'))
            ->with(['user', 'reviewable'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function upsertFor(Model $target, User $user, array $attributes): Review
    {
        return Review::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'reviewable_type' => $target->getMorphClass(),
                'reviewable_id' => $target->getKey(),
            ],
            $attributes,
        );
    }

    public function delete(Review $review): void
    {
        $review->delete();
    }
}
