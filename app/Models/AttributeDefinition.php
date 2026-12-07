<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'key', 'label_ar', 'label_en', 'value_type', 'applies_to', 'unit', 'is_promoted', 'usage_count', 'created_by',
])]
class AttributeDefinition extends Model
{
    protected function casts(): array
    {
        return ['is_promoted' => 'boolean', 'usage_count' => 'integer'];
    }

    public function label(): string
    {
        return app()->getLocale() === 'ar' ? $this->label_ar : $this->label_en;
    }
}
