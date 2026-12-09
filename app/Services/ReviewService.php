<?php

namespace App\Services;

use App\Data\ReviewData;
use App\Events\ReviewPosted;
use App\Models\AlcoholBrand;
use App\Models\AlcoholType;
use App\Models\Batch;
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
        private readonly AggregateService $aggregates,
    ) {}

    public function post(User $user, Model $target, ReviewData $data): Review
    {
        if ($user->isBanned()) {
            throw ValidationException::withMessages(['rating' => __('site.errors.banned')]);
        }

        if ($user->is_seeded) {
            throw ValidationException::withMessages(['rating' => __('site.errors.seeded_account')]);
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
            'is_seeded' => false,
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
        match (true) {
            $target instanceof Batch => $this->refreshBatch($target),
            $target instanceof OilOffer => $this->refreshOffer($target),
            $target instanceof AlcoholBrand, $target instanceof AlcoholType => $this->aggregates->refreshAlcohol($target),
            default => null,
        };
    }

    private function refreshBatch(Batch $batch): void
    {
        $this->aggregates->refreshBatch($batch);
        $this->aggregates->refreshFormula($batch->formula()->first());
    }

    private function refreshOffer(OilOffer $offer): void
    {
        $this->aggregates->refreshOffer($offer);

        if ($offer->oil) {
            $this->aggregates->refreshOil($offer->oil);
        }
    }

    private function ownsTarget(User $user, Model $target): bool
    {
        return match (true) {
            $target instanceof Batch => $target->author_id === $user->id,
            $target instanceof Oil, $target instanceof OilOffer => $target->created_by === $user->id,
            default => false,
        };
    }
}
