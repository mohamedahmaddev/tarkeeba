<?php

namespace App\Repositories\Eloquent;

use App\Models\Oil;
use App\Support\OilAliases;
use App\Models\Section;
use App\Repositories\Contracts\OilRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EloquentOilRepository implements OilRepositoryInterface
{
    public function paginate(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $query = Oil::query()->published()->with(['section', 'offers.house']);

        if (! empty($filters['section_ids'])) {
            $query->whereIn('section_id', (array) $filters['section_ids']);
        }

        if (! empty($filters['family'])) {
            $query->where('family', $filters['family']);
        }

        if (! empty($filters['q'])) {
            $like = '%'.mb_strtolower(trim((string) $filters['q'])).'%';
            $aliases = OilAliases::expand((string) $filters['q']);

            $query->where(function (Builder $inner) use ($like, $aliases) {
                $inner->whereRaw('lower(name) like ?', [$like])
                    ->orWhereRaw('lower(coalesce(name_en, \'\')) like ?', [$like])
                    ->orWhereRaw('lower(coalesce(origin, \'\')) like ?', [$like])
                    ->orWhereRaw('lower(coalesce(cas, \'\')) like ?', [$like]);

                foreach ($aliases as $alias) {
                    $aliasLike = '%'.mb_strtolower($alias).'%';
                    $inner->orWhereRaw('lower(name) like ?', [$aliasLike])
                        ->orWhereRaw('lower(coalesce(name_en, \'\')) like ?', [$aliasLike]);
                }
            });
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

        return $query->paginate($perPage)->withQueryString();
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
            ->with(['section', 'offers' => fn ($q) => $q->orderByDesc('rating_avg'), 'offers.house'])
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
