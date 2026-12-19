<?php

namespace App\Repositories\Eloquent;

use App\Models\Formula;
use App\Models\Oil;
use App\Models\Section;
use App\Models\User;
use App\Repositories\Eloquent\EloquentFormulaRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EloquentFormulaRepository
{
    public function paginate(array $filters, int $perPage = 30): LengthAwarePaginator
    {
        $page = $this->query($filters)->paginate($perPage)->withQueryString();

        // The same second attempt the oil catalogue makes: one letter out and
        // the formula still turns up instead of an empty page.
        if (($filters['q'] ?? '') !== '' && $page->total() === 0) {
            $fuzzy = app(\App\Services\FuzzySearch::class);
            $page = $fuzzy->page($fuzzy->formulas((string) $filters['q'], 120), $perPage)?->withQueryString() ?? $page;
        }

        return $page;
    }

    public function featured(int $limit = 3): Collection
    {
        return Formula::query()->published()
            ->where('is_featured', true)
            ->with(['author', 'section', 'oil'])
            ->latest('published_at')
            ->limit($limit)
            ->get();
    }

    public function latest(int $limit = 6): Collection
    {
        return Formula::query()->published()
            ->with(['author', 'section', 'oil'])
            ->latest('published_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function forSection(Section $section, array $filters, int $perPage = 30): LengthAwarePaginator
    {
        $filters['section_ids'] = $section->descendantIds();

        return $this->paginate($filters, $perPage);
    }

    public function forAuthor(User $author, int $perPage = 30): LengthAwarePaginator
    {
        return $this->query(['author_id' => $author->id, 'viewer' => request()->user()])
            ->paginate($perPage)
            ->withQueryString();
    }

    public function forOil(Oil $oil, int $limit = 6): Collection
    {
        $query = Formula::query()->published()->with(['author', 'section']);

        $this->whereUsesOil($query, (int) $oil->id);

        return $query
            ->orderByDesc('rating_count')
            ->orderByDesc('rating_avg')
            ->orderByDesc('observation_count')
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();
    }

    /**
     * A formula uses an oil either as the oil it is built around or as one of
     * the components in one of its batches. Both count as a real link.
     */
    private function whereUsesOil(Builder $query, int $oilId): void
    {
        $query->where(function (Builder $inner) use ($oilId) {
            $inner->where('oil_id', $oilId)
                ->orWhereHas('batches.components', fn (Builder $components) => $components->where('oil_id', $oilId));
        });
    }

    public function findBySlug(string $slug): ?Formula
    {
        return Formula::query()
            ->where('slug', $slug)
            ->with(['author', 'section', 'oil', 'batches.components'])
            ->first();
    }

    public function create(array $attributes): Formula
    {
        return Formula::query()->create($attributes);
    }

    public function update(Formula $formula, array $attributes): Formula
    {
        $formula->fill($attributes)->save();

        return $formula->refresh();
    }

    public function delete(Formula $formula): void
    {
        $formula->delete();
    }

    private function query(array $filters): Builder
    {
        $viewer = $filters['viewer'] ?? request()->user();
        $query = Formula::query()->visibleTo($viewer)->with(['author', 'section', 'oil']);

        if (! empty($filters['section_ids'])) {
            $query->whereIn('section_id', (array) $filters['section_ids']);
        }

        if (! empty($filters['oil_id'])) {
            $this->whereUsesOil($query, (int) $filters['oil_id']);
        }

        if (! empty($filters['author_id'])) {
            $query->where('author_id', (int) $filters['author_id']);
        }

        if (! empty($filters['alcohol_type'])) {
            $query->where('alcohol_type', $filters['alcohol_type']);
        }

        if (! empty($filters['status']) && $viewer?->isAdmin()) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['q'])) {
            $like = '%'.mb_strtolower(trim((string) $filters['q'])).'%';
            $query->where(function (Builder $inner) use ($like) {
                $inner->whereRaw('lower(title) like ?', [$like])
                    ->orWhereRaw('lower(coalesce(accord, \'\')) like ?', [$like])
                    ->orWhereRaw('lower(coalesce(summary, \'\')) like ?', [$like])
                    ->orWhereRaw('lower(coalesce(description, \'\')) like ?', [$like]);
            });
        }

        return match ($filters['sort'] ?? 'newest') {
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('rating_count'),
            'popular' => $query->orderByDesc('views')->orderByDesc('rating_count'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };
    }
}
