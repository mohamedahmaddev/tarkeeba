<?php

namespace App\Services;

use App\Models\AlcoholBrand;
use App\Models\AlcoholType;
use App\Models\Batch;
use App\Models\Formula;
use App\Models\Oil;
use App\Models\OilOffer;
use App\Models\Review;
use App\Models\User;

class AggregateService
{
    /**
     * Scores come from real ratings only. Seeded example rows are shown but never counted.
     */
    public function refreshBatch(Batch $batch): void
    {
        [$average, $count] = $this->score($batch->getMorphClass(), $batch->getKey());

        $batch->forceFill(['rating_avg' => $average, 'rating_count' => $count])->save();
    }

    public function refreshOffer(OilOffer $offer): void
    {
        [$average, $count] = $this->score($offer->getMorphClass(), $offer->getKey());

        $offer->forceFill(['rating_avg' => $average, 'rating_count' => $count])->save();
    }

    public function refreshOil(Oil $oil): void
    {
        $offerIds = $oil->offers()->pluck('id');

        $query = Review::query()->published()->real()
            ->where('reviewable_type', (new OilOffer)->getMorphClass())
            ->whereIn('reviewable_id', $offerIds);

        $count = (clone $query)->count();
        $average = $count > 0 ? round((float) (clone $query)->avg('rating'), 2) : 0;

        $oil->forceFill([
            'rating_avg' => $average,
            'rating_count' => $count,
            'offers_count' => $oil->offers()->count(),
            'formulas_count' => Formula::query()->published()->where('oil_id', $oil->id)->count(),
        ])->save();
    }

    /** A brand or a type of alcohol carries the same score as any other rated entry. */
    public function refreshAlcohol(AlcoholBrand|AlcoholType $alcohol): void
    {
        [$average, $count] = $this->score($alcohol->getMorphClass(), $alcohol->getKey());

        $alcohol->forceFill(['rating_avg' => $average, 'rating_count' => $count])->save();
    }

    public function refreshFormula(Formula $formula): void
    {
        $batchIds = $formula->batches()->pluck('id');

        $query = Review::query()->published()->real()
            ->where('reviewable_type', (new Batch)->getMorphClass())
            ->whereIn('reviewable_id', $batchIds);

        $count = (clone $query)->count();
        $average = $count > 0 ? round((float) (clone $query)->avg('rating'), 2) : 0;

        $observations = $formula->batches()
            ->join('observations', 'observations.batch_id', '=', 'batches.id');

        $formula->forceFill([
            'batch_count' => $batchIds->count(),
            'observation_count' => (clone $observations)->count(),
            'rating_avg' => $average,
            'rating_count' => $count,
            'last_observed_at' => (clone $observations)->max('observations.observed_at'),
        ])->save();
    }

    public function refreshUser(User $user): void
    {
        $user->forceFill([
            'formulas_count' => Formula::query()->where('author_id', $user->id)->count(),
            'observations_count' => $user->observations()->count(),
        ])->save();
    }

    /**
     * @return array{0: float, 1: int}
     */
    private function score(string $type, int $id): array
    {
        $query = Review::query()->published()->real()
            ->where('reviewable_type', $type)
            ->where('reviewable_id', $id);

        $count = (clone $query)->count();

        return [$count > 0 ? round((float) (clone $query)->avg('rating'), 2) : 0, $count];
    }
}
