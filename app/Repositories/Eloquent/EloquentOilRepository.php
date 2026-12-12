<?php

namespace App\Repositories\Eloquent;

use App\Models\Oil;
use App\Support\OilAliases;
use App\Support\SearchText;
use App\Models\Section;
use App\Repositories\Eloquent\EloquentOilRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EloquentOilRepository
{
    public function paginate(array $filters, int $perPage = 30): LengthAwarePaginator
    {
        $query = Oil::query()->published()->with(['section', 'offers.house']);

        if (! empty($filters['section_ids'])) {
            $query->whereIn('section_id', (array) $filters['section_ids']);
        }

        if (! empty($filters['family'])) {
            $query->where('family', $filters['family']);
        }

        $plainQuery = SearchText::normalize((string) ($filters['q'] ?? ''));

        if ($plainQuery !== '') {
            $terms = SearchText::terms((string) $filters['q']);
            $aliases = array_map([SearchText::class, 'normalize'], OilAliases::expand((string) $filters['q']));

            $query->where(function (Builder $inner) use ($plainQuery, $terms, $aliases) {
                $inner->where('search_text', 'like', '%'.$plainQuery.'%')
                    ->orWhere('search_latin', 'like', '%'.$plainQuery.'%');

                foreach (array_merge($terms, $aliases) as $term) {
                    if ($term !== '') {
                        $inner->orWhere('search_text', 'like', '%'.$term.'%');
                    }
                }
            });
        }

        if ($plainQuery !== '') {
            // The whole phrase the person typed first, then the rest.
            $query->orderByRaw('case when search_text like ? or search_latin like ? then 0 else 1 end', ['%'.$plainQuery.'%', '%'.$plainQuery.'%']);
        }

        $scope = (string) ($filters['scope'] ?? '');

        if ($scope === 'offers') {
            $query->has('offers');
        } elseif ($scope === 'reference') {
            $query->where('is_reference', true);
        }

        $query = match ($filters['sort'] ?? 'popular') {
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('rating_count'),
            'newest' => $query->orderByDesc('created_at'),
            'name' => $query->orderBy('name'),
            default => $query->orderByDesc('offers_count')->orderByDesc('rating_count'),
        };

        $page = $query->paginate($perPage)->withQueryString();

        if ($plainQuery !== '' && $page->total() === 0) {
            $fuzzy = $this->fuzzyMatches($plainQuery, $filters, $perPage);

            if ($fuzzy !== null) {
                return $fuzzy;
            }
        }

        return $page;
    }

    /**
     * When nothing matches exactly, look for the same words with a letter
     * missing, added or swapped. The catalogue is small enough to score in
     * PHP, and this keeps one search behaviour on sqlite and on Postgres.
     */
    private function fuzzyMatches(string $plainQuery, array $filters, int $perPage): ?LengthAwarePaginator
    {
        $terms = SearchText::terms($plainQuery);

        if ($terms === []) {
            return null;
        }

        $base = Oil::query()->published()->select(['id', 'name', 'name_en', 'origin', 'cas', 'search_text', 'search_latin']);

        if (! empty($filters['section_ids'])) {
            $base->whereIn('section_id', (array) $filters['section_ids']);
        }

        if (! empty($filters['family'])) {
            $base->where('family', $filters['family']);
        }

        $scored = [];

        foreach ($base->cursor() as $oil) {
            $haystack = (string) ($oil->search_text ?: SearchText::normalize(implode(' ', array_filter([
                $oil->name, $oil->name_en, $oil->origin, $oil->cas,
            ]))));

            $haystack .= ' '.$oil->search_latin;
            $total = 0;

            foreach ($terms as $term) {
                $score = SearchText::score($term, $haystack);

                if ($score === 0) {
                    $total = 0;
                    break;
                }

                $total += $score;
            }

            if ($total > 0) {
                $scored[$oil->id] = $total;
            }
        }

        if ($scored === []) {
            return null;
        }

        arsort($scored);

        $ids = array_keys($scored);
        $current = (int) Paginator::resolveCurrentPage();
        $slice = array_slice($ids, ($current - 1) * $perPage, $perPage);

        $items = Oil::query()->with(['section', 'offers.house'])->whereIn('id', $slice)->get()
            ->sortBy(fn (Oil $oil) => array_search($oil->id, $slice, true))
            ->values();

        return new \Illuminate\Pagination\LengthAwarePaginator($items, count($ids), $perPage, $current, [
            'path' => Paginator::resolveCurrentPath(),
            'query' => request()->query(),
        ]);
    }

    public function top(int $limit = 8): Collection
    {
        return Oil::query()->published()
            ->with(['section'])
            ->orderByDesc('rating_count')
            ->orderByDesc('rating_avg')
            ->limit($limit)
            ->get();
    }

    public function forSection(Section $section, int $limit = 8): Collection
    {
        return Oil::query()->published()
            ->whereIn('section_id', $section->descendantIds())
            ->orderByDesc('rating_count')
            ->limit($limit)
            ->get();
    }

    public function findBySlug(string $slug): ?Oil
    {
        return Oil::query()
            ->where('slug', $slug)
            ->with(['section', 'sources', 'offers' => fn ($q) => $q->orderByDesc('rating_avg'), 'offers.house'])
            ->first();
    }

    public function create(array $attributes): Oil
    {
        return Oil::query()->create($attributes);
    }

    public function update(Oil $oil, array $attributes): Oil
    {
        $oil->fill($attributes)->save();

        return $oil->refresh();
    }
}
