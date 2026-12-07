<?php

namespace App\Services;

use App\Models\AttributeDefinition;
use App\Models\AttributeValue;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AttributeService
{
    /**
     * Free structured fields: a named key, an optional unit, a value of whatever shape the author used.
     *
     * @param  array<int, array{key?: string, value?: mixed, unit?: ?string, group?: ?string}>  $rows
     */
    public function sync(Model $model, array $rows): void
    {
        $kept = [];

        foreach (array_values($rows) as $position => $row) {
            $key = trim((string) ($row['key'] ?? ''));

            if ($key === '') {
                continue;
            }

            $key = mb_substr(preg_replace('/\s+/u', '_', $key), 0, 80);
            $unit = isset($row['unit']) && $row['unit'] !== '' ? mb_substr((string) $row['unit'], 0, 40) : null;
            $raw = $row['value'] ?? null;
            $group = in_array(($row['group'] ?? ''), AttributeValue::GROUPS, true) ? $row['group'] : 'process';

            $attributes = ['key' => $key, 'group' => $group, 'unit' => $unit, 'position' => $position];

            if (is_bool($raw)) {
                $attributes['value_bool'] = $raw;
            } elseif (is_numeric($raw) && $raw !== '') {
                $attributes['value_number'] = (float) $raw;
            } elseif (is_string($raw) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
                $attributes['value_date'] = $raw;
            } elseif (is_string($raw) && in_array(mb_strtolower($raw), ['yes', 'no', 'نعم', 'لا'], true)) {
                $attributes['value_bool'] = in_array(mb_strtolower($raw), ['yes', 'نعم'], true);
            } else {
                $attributes['value_text'] = (string) $raw;
            }

            $kept[] = $attributes;

            AttributeDefinition::query()->firstOrCreate(
                ['key' => $key],
                [
                    'label_ar' => str_replace('_', ' ', $key),
                    'label_en' => str_replace('_', ' ', $key),
                    'value_type' => isset($attributes['value_number']) ? 'number' : (isset($attributes['value_bool']) ? 'bool' : (isset($attributes['value_date']) ? 'date' : 'text')),
                    'applies_to' => $model instanceof \App\Models\Observation ? 'observation' : 'batch',
                    'unit' => $unit,
                ],
            );
        }

        $model->attributes()->delete();

        foreach ($kept as $attributes) {
            $model->attributes()->create($attributes);
        }
    }

    public function promote(AttributeDefinition $definition, User $user, ?string $labelAr = null, ?string $labelEn = null, ?string $unit = null): AttributeDefinition
    {
        $definition->forceFill([
            'label_ar' => $labelAr ?: $definition->label_ar,
            'label_en' => $labelEn ?: $definition->label_en,
            'unit' => $unit ?? $definition->unit,
            'is_promoted' => true,
        ])->save();

        return $definition;
    }

    public function usageCount(AttributeDefinition $definition): int
    {
        return AttributeValue::query()->where('key', $definition->key)->count();
    }
}
