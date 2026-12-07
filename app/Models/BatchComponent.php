<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'batch_id', 'role', 'oil_id', 'oil_offer_id', 'name', 'amount_value', 'unit_id',
    'amount_text', 'percent_derived', 'density_g_ml', 'note', 'position',
])]
class BatchComponent extends Model
{
    public const ROLES = ['oil', 'alcohol', 'water', 'additive', 'fixative', 'solvent', 'other'];

    protected function casts(): array
    {
        return [
            'amount_value' => 'float',
            'percent_derived' => 'float',
            'density_g_ml' => 'float',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function oil(): BelongsTo
    {
        return $this->belongsTo(Oil::class);
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(OilOffer::class, 'oil_offer_id');
    }

    public function roleLabel(): string
    {
        return __('site.roles.'.$this->role);
    }

    public function amountAsWritten(): string
    {
        if ($this->amount_text) {
            return $this->amount_text;
        }

        if ($this->amount_value === null) {
            return '—';
        }

        $value = rtrim(rtrim(number_format($this->amount_value, 3, '.', ','), '0'), '.');

        return trim($value.' '.($this->unit?->label() ?? ''));
    }
}
