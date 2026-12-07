<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\BatchComponent;
use App\Models\Formula;
use App\Models\Revision;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BatchService
{
    public function __construct(
        private readonly Slugger $slugger,
        private readonly UnitConverter $converter,
        private readonly AggregateService $aggregates,
        private readonly AttributeService $attributes,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $components
     * @param  array<int, array<string, mixed>>  $attributes
     */
    public function create(Formula $formula, User $author, array $data, array $components, array $attributes = []): Batch
    {
        return DB::transaction(function () use ($formula, $author, $data, $components, $attributes) {
            $batch = Batch::query()->create([
                'formula_id' => $formula->id,
                'author_id' => $author->id,
                'label' => $data['label'] ?: __('site.batch.default_label'),
                'slug' => $this->uniqueSlug($formula, $data['label'] ?: 'batch'),
                'mixed_on' => $data['mixed_on'] ?? null,
                'bottle_size_value' => $data['bottle_size_value'] ?? null,
                'bottle_size_unit_id' => $data['bottle_size_unit_id'] ?? null,
                'batch_size_value' => $data['batch_size_value'] ?? null,
                'batch_size_unit_id' => $data['batch_size_unit_id'] ?? null,
                'alcohol_type' => $data['alcohol_type'] ?? null,
                'alcohol_abv' => $data['alcohol_abv'] ?? null,
                'water_included' => (bool) ($data['water_included'] ?? false),
                'rest_days' => $data['rest_days'] ?? null,
                'storage_place' => $data['storage_place'] ?? null,
                'temperature_c' => $data['temperature_c'] ?? null,
                'light_exposure' => $data['light_exposure'] ?? null,
                'notes' => $data['notes'] ?? null,
                'is_seeded' => (bool) ($data['is_seeded'] ?? false),
            ]);

            $this->syncComponents($batch, $components);
            $this->attributes->sync($batch, $attributes);
            $this->aggregates->refreshFormula($formula->refresh());

            return $batch->refresh();
        });
    }

    /**
     * Quantities stay editable, but every change keeps the previous numbers visible on the page.
     */
    public function update(Batch $batch, User $user, array $data, ?array $components = null, ?array $attributes = null, ?string $reason = null): Batch
    {
        return DB::transaction(function () use ($batch, $user, $data, $components, $attributes, $reason) {
            Revision::query()->create([
                'revisionable_type' => $batch->getMorphClass(),
                'revisionable_id' => $batch->id,
                'user_id' => $user->id,
                'snapshot' => $batch->snapshot(),
                'reason' => $reason,
            ]);

            $batch->fill([
                'label' => $data['label'] ?? $batch->label,
                'mixed_on' => $data['mixed_on'] ?? $batch->mixed_on,
                'bottle_size_value' => $data['bottle_size_value'] ?? null,
                'bottle_size_unit_id' => $data['bottle_size_unit_id'] ?? null,
                'batch_size_value' => $data['batch_size_value'] ?? null,
                'batch_size_unit_id' => $data['batch_size_unit_id'] ?? null,
                'alcohol_type' => $data['alcohol_type'] ?? null,
                'alcohol_abv' => $data['alcohol_abv'] ?? null,
                'water_included' => (bool) ($data['water_included'] ?? false),
                'rest_days' => $data['rest_days'] ?? null,
                'storage_place' => $data['storage_place'] ?? null,
                'temperature_c' => $data['temperature_c'] ?? null,
                'light_exposure' => $data['light_exposure'] ?? null,
                'notes' => $data['notes'] ?? null,
            ])->save();

            if ($components !== null) {
                $this->syncComponents($batch, $components);
            }

            if ($attributes !== null) {
                $this->attributes->sync($batch, $attributes);
            }

            $this->aggregates->refreshFormula($batch->formula()->first());

            return $batch->refresh();
        });
    }

    public function uniqueSlug(Formula $formula, string $label, ?int $ignoreId = null): string
    {
        $base = $this->slugger->base($label);
        $slug = $base;
        $suffix = 1;

        while (Batch::query()->where('formula_id', $formula->id)->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $suffix++;
            $slug = $base.'-'.$suffix;
        }

        return $slug;
    }

    public function delete(Batch $batch): void
    {
        $formula = $batch->formula;
        $batch->delete();

        if ($formula) {
            $this->aggregates->refreshFormula($formula->refresh());
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function syncComponents(Batch $batch, array $rows): void
    {
        $batch->components()->delete();

        $position = 0;

        foreach ($rows as $row) {
            $role = in_array(($row['role'] ?? ''), BatchComponent::ROLES, true) ? $row['role'] : 'other';
            $name = isset($row['name']) ? trim((string) $row['name']) : '';
            $amountText = isset($row['amount_text']) && $row['amount_text'] !== '' ? (string) $row['amount_text'] : null;
            $amount = isset($row['amount_value']) && $row['amount_value'] !== '' ? (float) $row['amount_value'] : null;
            $unitId = isset($row['unit_id']) && $row['unit_id'] !== '' ? (int) $row['unit_id'] : null;
            $unitCode = isset($row['unit']) && $row['unit'] !== '' ? (string) $row['unit'] : null;

            if (! $unitId && $unitCode) {
                $unitId = Unit::query()->where('code', $unitCode)->value('id');
            }

            if ($name === '' && $amount === null && $amountText === null && empty($row['oil_id']) && empty($row['oil_offer_id'])) {
                continue;
            }

            $batch->components()->create([
                'role' => $role,
                'oil_id' => ! empty($row['oil_id']) ? (int) $row['oil_id'] : null,
                'oil_offer_id' => ! empty($row['oil_offer_id']) ? (int) $row['oil_offer_id'] : null,
                'name' => $name !== '' ? mb_substr($name, 0, 160) : null,
                'amount_value' => $amount,
                'unit_id' => $unitId,
                'amount_text' => $amountText ? mb_substr($amountText, 0, 120) : null,
                'density_g_ml' => isset($row['density_g_ml']) && $row['density_g_ml'] !== '' ? (float) $row['density_g_ml'] : null,
                'note' => isset($row['note']) && $row['note'] !== '' ? mb_substr((string) $row['note'], 0, 255) : null,
                'position' => $position++,
            ]);
        }

        $this->converter->applyPercentages($batch->components()->with('unit')->get());
    }
}
