<?php

namespace App\Services;

use App\Models\BatchComponent;
use App\Models\Unit;

class UnitConverter
{
    public function convert(?float $value, ?Unit $from, ?Unit $to, ?float $density = null): ?float
    {
        if ($value === null || ! $from || ! $to) {
            return null;
        }

        if ($from->dimension === $to->dimension) {
            return $value * $from->to_base / $to->to_base;
        }

        $grams = $this->toGrams($value, $from, $density);
        $millilitres = $this->toMillilitres($value, $from, $density);

        return match ($to->dimension) {
            Unit::MASS => $grams !== null ? $grams / $to->to_base : null,
            Unit::VOLUME => $millilitres !== null ? $millilitres / $to->to_base : null,
            default => null,
        };
    }

    public function toGrams(?float $value, Unit $unit, ?float $density = null): ?float
    {
        return match ($unit->dimension) {
            Unit::MASS => $value === null ? null : $value * $unit->to_base,
            Unit::VOLUME => ($value === null || ! $density) ? null : $value * $unit->to_base * $density,
            default => null,
        };
    }

    public function toMillilitres(?float $value, Unit $unit, ?float $density = null): ?float
    {
        return match ($unit->dimension) {
            Unit::VOLUME => $value === null ? null : $value * $unit->to_base,
            Unit::MASS => ($value === null || ! $density) ? null : ($value * $unit->to_base) / $density,
            default => null,
        };
    }

    /**
     * Fill percent_derived on each component, keeping the author's own wording intact.
     */
    public function applyPercentages(iterable $components): void
    {
        $rows = [];

        foreach ($components as $component) {
            /** @var BatchComponent $component */
            $unit = $component->unit;
            $value = $component->amount_value;

            if ($value === null) {
                $rows[] = ['component' => $component, 'dimension' => null, 'amount' => null, 'share' => null];

                continue;
            }

            if (! $unit || $unit->dimension === Unit::RATIO) {
                $rows[] = ['component' => $component, 'dimension' => 'ratio', 'amount' => $value, 'share' => $value];

                continue;
            }

            $dimension = in_array($unit->dimension, [Unit::MASS, Unit::VOLUME, Unit::COUNT], true) ? $unit->dimension : null;

            $rows[] = [
                'component' => $component,
                'dimension' => $dimension,
                'amount' => $dimension ? $value * $unit->to_base : null,
                'share' => null,
            ];
        }

        foreach (['mass', 'volume', 'count'] as $dimension) {
            $group = array_filter($rows, fn ($row) => $row['dimension'] === $dimension && $row['amount'] !== null);
            $total = array_sum(array_column($group, 'amount'));

            if ($total <= 0) {
                continue;
            }

            foreach ($group as $row) {
                $row['component']->percent_derived = round($row['amount'] / $total * 100, 2);
            }
        }

        foreach ($rows as $row) {
            if ($row['dimension'] === 'ratio' && $row['share'] !== null) {
                $row['component']->percent_derived = round((float) $row['share'], 2);
            }
        }

        foreach ($components as $component) {
            $component->save();
        }
    }
}
