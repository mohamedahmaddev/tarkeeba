<?php

namespace App\Services;

use App\Models\BatchComponent;
use App\Models\Formula;
use App\Models\Oil;
use App\Models\OilOffer;
use App\Models\Review;
use Illuminate\Support\Facades\DB;

class MergeService
{
    public function __construct(private readonly AggregateService $aggregates) {}

    public function mergeOils(Oil $from, Oil $to): void
    {
        DB::transaction(function () use ($from, $to) {
            OilOffer::query()->where('oil_id', $from->id)->update(['oil_id' => $to->id]);
            Formula::query()->where('oil_id', $from->id)->update(['oil_id' => $to->id]);
            BatchComponent::query()->where('oil_id', $from->id)->update(['oil_id' => $to->id]);
            DB::table('oils')->where('id', $from->id)->delete();
        });

        $this->aggregates->refreshOil($to->refresh());
    }

    public function mergeOffers(OilOffer $from, OilOffer $to): void
    {
        DB::transaction(function () use ($from, $to) {
            BatchComponent::query()->where('oil_offer_id', $from->id)->update(['oil_offer_id' => $to->id]);

            $existing = Review::query()
                ->where('reviewable_type', $to->getMorphClass())
                ->where('reviewable_id', $to->id)
                ->pluck('rating', 'user_id');

            $reviews = Review::query()
                ->where('reviewable_type', $from->getMorphClass())
                ->where('reviewable_id', $from->id)
                ->get();

            foreach ($reviews as $review) {
                if ($existing->has($review->user_id)) {
                    if ((int) $existing[$review->user_id] < (int) $review->rating) {
                        Review::query()
                            ->where('reviewable_type', $to->getMorphClass())
                            ->where('reviewable_id', $to->id)
                            ->where('user_id', $review->user_id)
                            ->update(['rating' => $review->rating]);
                    }

                    $review->delete();

                    continue;
                }

                $review->forceFill([
                    'reviewable_type' => $to->getMorphClass(),
                    'reviewable_id' => $to->id,
                ])->save();
            }

            DB::table('oil_offers')->where('id', $from->id)->delete();
        });

        $this->aggregates->refreshOffer($to->refresh());

        if ($to->oil) {
            $this->aggregates->refreshOil($to->oil);
        }
    }
}
