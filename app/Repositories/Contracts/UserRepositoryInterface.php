<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface UserRepositoryInterface
{
    public function topContributors(int $limit = 8): Collection;

    public function findByUsername(string $username): ?User;

    public function search(string $term, int $limit = 10): Collection;
}
