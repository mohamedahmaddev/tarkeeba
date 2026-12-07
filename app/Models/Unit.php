<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'label_ar', 'label_en', 'dimension', 'to_base', 'is_custom', 'created_by'])]
class Unit extends Model
{
    public const MASS = 'mass';

    public const VOLUME = 'volume';

    public const COUNT = 'count';

    public const RATIO = 'ratio';

    protected function casts(): array
    {
        return ['to_base' => 'float', 'is_custom' => 'boolean'];
    }

    public function label(): string
    {
        return app()->getLocale() === 'ar' ? $this->label_ar : $this->label_en;
    }

    public static function byCode(string $code): ?self
    {
        return static::query()->where('code', $code)->first();
    }
}
