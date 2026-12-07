<?php

namespace App\Repositories\Contracts;

use App\Models\Section;
use Illuminate\Database\Eloquent\Collection;

interface SectionRepositoryInterface
{
    public function tree(): Collection;

    public function flat(): Collection;

    public function findBySlug(string $slug): ?Section;
}
