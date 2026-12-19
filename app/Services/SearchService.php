<?php

namespace App\Services;

use App\Models\AlcoholBrand;
use App\Models\AlcoholType;
use App\Models\House;
use App\Models\Question;
use App\Models\Section;
use App\Repositories\Eloquent\EloquentFormulaRepository;
use App\Repositories\Eloquent\EloquentOilRepository;
use App\Repositories\Eloquent\EloquentUserRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class SearchService
{
    public function __construct(
        private readonly EloquentFormulaRepository $formulas,
        private readonly EloquentOilRepository $oils,
        private readonly EloquentUserRepository $users,
        private readonly FuzzySearch $fuzzy,
    ) {}

    /**
     * @return array{term: string, questions: Collection, formulas: Collection, oils: Collection, people: Collection, houses: Collection}
     */
    public function run(string $term, ?string $type = null, ?Section $section = null): array
    {
        $term = trim($term);
        $empty = new Collection;

        if ($term === '') {
            return ['term' => '', 'questions' => $empty, 'formulas' => $empty, 'oils' => $empty, 'people' => $empty, 'houses' => $empty, 'alcohols' => []];
        }

        $sectionIds = $section?->descendantIds() ?? [];

        $formulas = $this->formulas->paginate(['q' => $term, 'section_ids' => $sectionIds], 20)->getCollection();
        $oils = $this->oils->paginate(['q' => $term, 'section_ids' => $sectionIds], 20)->getCollection();

        // A word with a letter missing or swapped is retried before the page
        // says nothing matched: the same fallback the oil catalogue has.
        if ($formulas->isEmpty()) {
            $formulas = $this->fuzzy->formulas($term, 20);
        }
        $people = $this->users->search($term, 12);

        $questions = Question::query()
            ->published()
            ->matchingText($term, includeAnswers: true)
            ->with(['user', 'tags'])
            ->orderByDesc('votes_count')
            ->limit(15)
            ->get();

        if ($questions->isEmpty()) {
            $questions = $this->fuzzy->questions($term, 15);
        }

        $like = '%'.mb_strtolower($term).'%';
        $houses = House::query()
            ->where(function (Builder $query) use ($like) {
                $query->whereRaw('lower(name) like ?', [$like])
                    ->orWhereRaw('lower(coalesce(name_en, \'\')) like ?', [$like]);
            })
            ->limit(12)
            ->get();

        $alcohols = $type === null || $type === 'alcohols' ? $this->alcoholMatches($like) : [];

        return match ($type) {
            'questions' => ['term' => $term, 'questions' => $questions, 'formulas' => $empty, 'oils' => $empty, 'people' => $empty, 'houses' => $empty, 'alcohols' => []],
            'formulas' => ['term' => $term, 'questions' => $empty, 'formulas' => $formulas, 'oils' => $empty, 'people' => $empty, 'houses' => $empty, 'alcohols' => []],
            'oils' => ['term' => $term, 'questions' => $empty, 'formulas' => $empty, 'oils' => $oils, 'people' => $empty, 'houses' => $empty, 'alcohols' => []],
            'people' => ['term' => $term, 'questions' => $empty, 'formulas' => $empty, 'oils' => $empty, 'people' => $people, 'houses' => $empty, 'alcohols' => []],
            default => ['term' => $term, 'questions' => $questions, 'formulas' => $formulas, 'oils' => $oils, 'people' => $people, 'houses' => $houses, 'alcohols' => $alcohols],
        };
    }

    /**
     * Alcohol brands and strengths whose name or summary carries the term, so a
     * search for either spelling of a name (يورو فارم / يور فارم) lands on the page.
     *
     * @return array<int, array{title: string, url: string, kind: string}>
     */
    private function alcoholMatches(string $like): array
    {
        $types = AlcoholType::query()
            ->where(function (Builder $query) use ($like) {
                $query->whereRaw('lower(name_ar) like ?', [$like])
                    ->orWhereRaw('lower(coalesce(name_en, \'\')) like ?', [$like])
                    ->orWhereRaw('lower(coalesce(summary_ar, \'\')) like ?', [$like]);
            })
            ->orderBy('position')
            ->limit(8)
            ->get()
            ->map(fn (AlcoholType $row) => ['title' => $row->name_ar, 'url' => $row->url(), 'kind' => 'type']);

        $brands = AlcoholBrand::query()
            ->whereRaw('lower(name_ar) like ?', [$like])
            ->orderBy('position')
            ->limit(8)
            ->get()
            ->map(fn (AlcoholBrand $row) => ['title' => $row->name_ar, 'url' => $row->url(), 'kind' => 'brand']);

        return $types->concat($brands)->all();
    }
}
