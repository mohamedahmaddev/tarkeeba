<?php

namespace App\Repositories\Contracts;

use App\Models\Formula;
use App\Models\Oil;
use App\Models\Section;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface FormulaRepositoryInterface
{
    public function paginate(array $filters, int $perPage = 12): LengthAwarePaginator;

    public function featured(int $limit = 3): Collection;

    public function latest(int $limit = 6): Collection;

    public function forSection(Section $section, array $filters, int $perPage = 12): LengthAwarePaginator;

    public function forAuthor(User $author, int $perPage = 12): LengthAwarePaginator;

    public function forOil(Oil $oil, int $limit = 6): Collection;

    public function findBySlug(string $slug): ?Formula;

    public function create(array $attributes): Formula;

    public function update(Formula $formula, array $attributes): Formula;

    public function delete(Formula $formula): void;
}
