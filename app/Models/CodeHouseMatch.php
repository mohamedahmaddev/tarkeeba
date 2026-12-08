<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CodeHouseMatch extends Model
{
    protected $fillable = [
        'perfume_code_id', 'house_id', 'house_name', 'ratio', 'ratio_percent', 'ratio_kind',
        'stance', 'mentions', 'note_ar', 'note_en', 'is_seeded', 'position',
    ];

    protected function casts(): array
    {
        return [
            'is_seeded' => 'boolean',
            'ratio_percent' => 'float',
            'mentions' => 'integer',
        ];
    }

    public function code(): BelongsTo
    {
        return $this->belongsTo(PerfumeCode::class, 'perfume_code_id');
    }

    public function house(): BelongsTo
    {
        return $this->belongsTo(House::class);
    }

    public function isPollShare(): bool
    {
        return $this->ratio_kind === 'poll_share';
    }

    public function isFar(): bool
    {
        return $this->stance === 'far';
    }

    public function stanceLabel(): string
    {
        return __('codes.stance.'.$this->stance);
    }
}
