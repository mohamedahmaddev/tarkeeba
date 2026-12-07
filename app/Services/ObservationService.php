<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Observation;
use App\Models\User;
use Illuminate\Support\Carbon;

class ObservationService
{
    public function __construct(
        private readonly AggregateService $aggregates,
        private readonly AttributeService $attributes,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $attributes
     */
    public function create(Batch $batch, User $author, array $data, array $attributes = []): Observation
    {
        $observedAt = ! empty($data['observed_at']) ? Carbon::parse($data['observed_at']) : now();

        $observation = $batch->observations()->create([
            'author_id' => $author->id,
            'observed_at' => $observedAt->toDateString(),
            'days_after_mix' => $batch->mixed_on ? max(0, $batch->mixed_on->diffInDays($observedAt)) : null,
            'longevity_hours' => $data['longevity_hours'] ?? null,
            'projection' => $data['projection'] ?? null,
            'sillage' => $data['sillage'] ?? null,
            'colour' => $data['colour'] ?? null,
            'cloudiness' => $data['cloudiness'] ?? null,
            'sediment' => $data['sediment'] ?? null,
            'stains' => $data['stains'] ?? null,
            'skin_reaction' => $data['skin_reaction'] ?? null,
            'would_repeat' => $data['would_repeat'] ?? null,
            'verdict' => $data['verdict'] ?? null,
            'is_seeded' => (bool) ($data['is_seeded'] ?? false),
        ]);

        if ($attributes) {
            $this->attributes->sync($observation, $attributes);
        }

        $this->aggregates->refreshFormula($batch->formula()->first());

        return $observation;
    }

    public function delete(Observation $observation): void
    {
        $formula = $observation->batch?->formula;
        $observation->delete();

        if ($formula) {
            $this->aggregates->refreshFormula($formula->refresh());
        }
    }
}
