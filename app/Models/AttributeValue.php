<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'attributable_type', 'attributable_id', 'key', 'group', 'value_number', 'value_text',
    'value_bool', 'value_date', 'unit', 'position',
])]
class AttributeValue extends Model
{
    protected $table = 'attributes';

    public const GROUPS = ['process', 'storage', 'environment', 'outcome', 'other'];

    protected function casts(): array
    {
        return [
            'value_number' => 'float',
            'value_bool' => 'boolean',
            'value_date' => 'date',
        ];
    }

    public function attributable(): MorphTo
    {
        return $this->morphTo();
    }

    public function definition(): ?AttributeDefinition
    {
        return AttributeDefinition::query()->where('key', $this->key)->first();
    }

    public function displayKey(): string
    {
        $definition = $this->definition();

        if ($definition) {
            return app()->getLocale() === 'ar' ? $definition->label_ar : $definition->label_en;
        }

        return str_replace('_', ' ', $this->key);
    }

    public function displayValue(): string
    {
        if ($this->value_text !== null && $this->value_text !== '') {
            return $this->value_text;
        }

        if ($this->value_number !== null) {
            $value = rtrim(rtrim(number_format($this->value_number, 4, '.', ','), '0'), '.');

            return trim($value.' '.($this->unit ?? ''));
        }

        if ($this->value_bool !== null) {
            return $this->value_bool ? __('site.common.yes') : __('site.common.no');
        }

        if ($this->value_date !== null) {
            return $this->value_date->format('Y-m-d');
        }

        return '—';
    }
}
