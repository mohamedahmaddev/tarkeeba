<?php

namespace App\Services;

use App\Data\ReviewData;
use App\Events\ReviewPosted;
use App\Models\Formula;
use App\Models\Oil;
use App\Models\OilOffer;
use App\Models\Review;
use App\Models\User;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class ReviewService
{
    public function __construct(
        private readonly ReviewRepositoryInterface $reviews,
        private readonly SpamGuard $spam,
    ) {}

    public function post(User $user, Model $target, ReviewData $data): Review
    {
        if ($user->isBanned()) {
            throw ValidationException::withMessages(['rating' => __('site.errors.banned')]);
        }

        if ($this->ownsTarget($user, $target)) {
            throw ValidationException::withMessages(['rating' => __('site.errors.own_content_review')]);
        }

        $reasons = $this->spam->inspect($user, $data->searchableText());
        $status = $this->spam->isHard($reasons) ? Review::STATUS_HIDDEN : Review::STATUS_PUBLISHED;

        $review = $this->reviews->upsertFor($target, $user, [
            'rating' => $data->rating,
            'title' => $data->title,
            'body' => $data->body,
            'status' => $status,
        ]);

        $this->refreshAggregate($target);
        ReviewPosted::dispatch($review);

        return $review;
    }

    public function delete(Review $review): void
    {
        $target = $review->reviewable;
        $this->reviews->delete($review);

        if ($target) {
            $this->refreshAggregate($target);
            ReviewPosted::dispatch($review);
        }
    }

    public function refreshAggregate(Model $target): void
    {
        $query = Review::query()->published()
            ->where('reviewable_type', $target->getMorphClass())
            ->where('reviewable_id', $target->getKey());

        $count = (clone $query)->count();
        $average = $count > 0 ? round((float) (clone $query)->avg('rating'), 2) : 0;

        if ($target instanceof Oil || $target instanceof OilOffer || $target instanceof Formula) {
            $target->forceFill(['rating_avg' => $average, 'rating_count' => $count])->save();
        }
    }

    private function ownsTarget(User $user, Model $target): bool
    {
        return match (true) {
            $target instanceof Formula => $target->author_id === $user->id,
            $target instanceof Oil, $target instanceof OilOffer => $target->created_by === $user->id,
            default => false,
        };
    }
}
