<?php

namespace App\Services;

use App\Models\Formula;
use App\Models\Oil;
use App\Models\Section;
use Illuminate\Support\Collection;

final class SectionDirectory
{
    public function index(): Collection
    {
        $sections = Section::query()->active()->orderBy('position')->orderBy('id')->get();
        $byParent = $sections->groupBy(fn (Section $section) => $section->parent_id ?? 0);
        $formulas = Formula::query()->published()->whereIn('section_id', $sections->modelKeys())
            ->selectRaw('section_id, count(*) as total')->groupBy('section_id')->pluck('total', 'section_id');
        $oils = Oil::query()->published()->whereIn('section_id', $sections->modelKeys())
            ->selectRaw('section_id, count(*) as total')->groupBy('section_id')->pluck('total', 'section_id');

        $groups = function (int $parent) use (&$groups, $byParent, $formulas, $oils): Collection {
            return $byParent->get($parent, collect())->map(function (Section $section) use (&$groups, $formulas, $oils): array {
                $children = $groups($section->id);

                return [
                    'section' => $section, 'children' => $children,
                    'formulas' => (int) $formulas->get($section->id, 0) + $children->sum('formulas'),
                    'oils' => (int) $oils->get($section->id, 0) + $children->sum('oils'),
                ];
            });
        };

        return $groups(0);
    }
}
