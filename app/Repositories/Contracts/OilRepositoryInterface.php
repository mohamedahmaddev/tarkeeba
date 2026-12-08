<?php

namespace App\Repositories\Contracts;

use App\Models\Oil;
use App\Models\Section;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface OilRepositoryInterface
{
    public function paginate(array $filters, int $perPage = 30): LengthAwarePaginator;

    public function top(int $limit = 8): Collection;

    public function forSection(Section $section, int $limit = 8): Collection;

    public function findBySlug(string $slug): ?Oil;

    public function create(array $attributes): Oil;

    public function update(Oil $oil, array $attributes): Oil;
}
