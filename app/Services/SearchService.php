<?php

namespace App\Services;

use App\Models\House;
use App\Models\Question;
use App\Models\Section;
use App\Repositories\Contracts\FormulaRepositoryInterface;
use App\Repositories\Contracts\OilRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class SearchService
{
    public function __construct(
        private readonly FormulaRepositoryInterface $formulas,
        private readonly OilRepositoryInterface $oils,
        private readonly UserRepositoryInterface $users,
    ) {}

    /**
     * @return array{term: string, questions: Collection, formulas: Collection, oils: Collection, people: Collection, houses: Collection}
     */
    public function run(string $term, ?string $type = null, ?Section $section = null): array
    {
        $term = trim($term);
        $empty = new Collection;

        if ($term === '') {
            return ['term' => '', 'questions' => $empty, 'formulas' => $empty, 'oils' => $empty, 'people' => $empty, 'houses' => $empty];
        }

        $sectionIds = $section?->descendantIds() ?? [];

        $formulas = $this->formulas->paginate(['q' => $term, 'section_ids' => $sectionIds], 20)->getCollection();
        $oils = $this->oils->paginate(['q' => $term, 'section_ids' => $sectionIds], 20)->getCollection();
        $people = $this->users->search($term, 12);

        $questions = Question::query()
            ->published()
            ->where(function (Builder $query) use ($term) {
                $like = '%'.mb_strtolower($term).'%';
                $query->whereRaw('lower(title) like ?', [$like])
                    ->orWhereRaw('lower(body) like ?', [$like])
                    ->orWhereHas('answers', fn ($answers) => $answers->whereRaw('lower(body) like ?', [$like]));
            })
            ->with(['user', 'tags'])
            ->orderByDesc('votes_count')
            ->limit(15)
            ->get();

        $like = '%'.mb_strtolower($term).'%';
        $houses = House::query()
            ->where(function (Builder $query) use ($like) {
                $query->whereRaw('lower(name) like ?', [$like])
                    ->orWhereRaw('lower(coalesce(name_en, \'\')) like ?', [$like]);
            })
            ->limit(12)
            ->get();

        return match ($type) {
            'questions' => ['term' => $term, 'questions' => $questions, 'formulas' => $empty, 'oils' => $empty, 'people' => $empty, 'houses' => $empty],
            'formulas' => ['term' => $term, 'questions' => $empty, 'formulas' => $formulas, 'oils' => $empty, 'people' => $empty, 'houses' => $empty],
            'oils' => ['term' => $term, 'questions' => $empty, 'formulas' => $empty, 'oils' => $oils, 'people' => $empty, 'houses' => $empty],
            'people' => ['term' => $term, 'questions' => $empty, 'formulas' => $empty, 'oils' => $empty, 'people' => $people, 'houses' => $empty],
            default => ['term' => $term, 'questions' => $questions, 'formulas' => $formulas, 'oils' => $oils, 'people' => $people, 'houses' => $houses],
        };
    }
}
