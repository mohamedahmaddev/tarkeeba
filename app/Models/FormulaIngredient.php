<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['formula_id', 'oil_id', 'name', 'percent', 'note', 'position'])]
class FormulaIngredient extends Model
{
    protected function casts(): array
    {
        return ['percent' => 'float', 'position' => 'integer'];
    }

    public function formula(): BelongsTo
    {
        return $this->belongsTo(Formula::class);
    }

    public function oil(): BelongsTo
    {
        return $this->belongsTo(Oil::class);
    }

    public function label(): string
    {
        return $this->oil?->displayName() ?: (string) $this->name;
    }
}
