<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['slug', 'title', 'user_id', 'section_id', 'hypothesis', 'variable', 'is_seeded'])]
class Experiment extends Model
{
    protected function casts(): array
    {
        return ['is_seeded' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function batches(): BelongsToMany
    {
        return $this->belongsToMany(Batch::class, 'experiment_members')
            ->withPivot(['label', 'position'])
            ->withTimestamps()
            ->orderBy('experiment_members.position');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function url(): string
    {
        return route('experiments.show', $this->slug);
    }
}
