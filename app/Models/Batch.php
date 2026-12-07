<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'formula_id', 'author_id', 'label', 'slug', 'mixed_on', 'bottle_size_value', 'bottle_size_unit_id',
    'batch_size_value', 'batch_size_unit_id', 'alcohol_type', 'alcohol_abv', 'water_included', 'rest_days',
    'storage_place', 'temperature_c', 'light_exposure', 'notes', 'is_seeded',
])]
class Batch extends Model
{
    protected function casts(): array
    {
        return [
            'mixed_on' => 'date',
            'water_included' => 'boolean',
            'is_seeded' => 'boolean',
            'bottle_size_value' => 'float',
            'batch_size_value' => 'float',
            'alcohol_abv' => 'float',
            'temperature_c' => 'float',
            'rest_days' => 'integer',
            'rating_avg' => 'float',
        ];
    }

    public function formula(): BelongsTo
    {
        return $this->belongsTo(Formula::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function bottleSizeUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'bottle_size_unit_id');
    }

    public function batchSizeUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'batch_size_unit_id');
    }

    public function components(): HasMany
    {
        return $this->hasMany(BatchComponent::class)->orderBy('position')->orderBy('id');
    }

    public function observations(): HasMany
    {
        return $this->hasMany(Observation::class)->orderBy('observed_at')->orderBy('id');
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }

    public function attributes(): MorphMany
    {
        return $this->morphMany(AttributeValue::class, 'attributable')->orderBy('position')->orderBy('id');
    }

    public function sources(): MorphMany
    {
        return $this->morphMany(Source::class, 'sourceable');
    }

    public function revisions(): MorphMany
    {
        return $this->morphMany(Revision::class, 'revisionable')->latest();
    }

    public function experiments(): BelongsToMany
    {
        return $this->belongsToMany(Experiment::class, 'experiment_members')
            ->withPivot(['label', 'position'])
            ->withTimestamps();
    }

    public function latestObservation(): ?Observation
    {
        return $this->observations->last();
    }

    public function componentOfRole(string $role): ?BatchComponent
    {
        return $this->components->firstWhere('role', $role);
    }

    public function oilSharePercent(): ?float
    {
        return $this->componentOfRole('oil')?->percent_derived;
    }

    public function alcoholSharePercent(): ?float
    {
        return $this->componentOfRole('alcohol')?->percent_derived;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function url(): string
    {
        return route('batches.show', [$this->formula->slug, $this->slug]);
    }

    public function labelText(): string
    {
        return $this->label ?: ('#'.$this->id);
    }

    public function snapshot(): array
    {
        $this->loadMissing(['components', 'attributes']);

        return [
            'label' => $this->label,
            'mixed_on' => optional($this->mixed_on)->toDateString(),
            'alcohol_type' => $this->alcohol_type,
            'alcohol_abv' => $this->alcohol_abv,
            'rest_days' => $this->rest_days,
            'storage_place' => $this->storage_place,
            'temperature_c' => $this->temperature_c,
            'light_exposure' => $this->light_exposure,
            'notes' => $this->notes,
            'components' => $this->components->map(fn (BatchComponent $c) => [
                'role' => $c->role,
                'name' => $c->name,
                'amount_value' => $c->amount_value,
                'unit' => $c->unit?->code,
                'amount_text' => $c->amount_text,
                'percent' => $c->percent_derived,
            ])->all(),
            'attributes' => $this->attributes->map(fn (AttributeValue $a) => [
                'key' => $a->key, 'value' => $a->displayValue(), 'unit' => $a->unit,
            ])->all(),
        ];
    }

    public function scopeSeeded(Builder $query): Builder
    {
        return $query->where('is_seeded', true);
    }
}
