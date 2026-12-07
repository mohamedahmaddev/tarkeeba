<?php

namespace App\Repositories\Eloquent;

use App\Models\Section;
use App\Repositories\Contracts\SectionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentSectionRepository implements SectionRepositoryInterface
{
    public function tree(): Collection
    {
        return Section::query()->roots()->with(['children' => function ($query) {
            $query->where('is_active', true)->with('children');
        }])->get();
    }

    public function flat(): Collection
    {
        return Section::query()->active()->orderBy('parent_id')->orderBy('position')->get();
    }

    public function findBySlug(string $slug): ?Section
    {
        return Section::query()->where('slug', $slug)->with('parent')->first();
    }
}
