<?php

namespace App\Repositories\Contracts;

use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface ReviewRepositoryInterface
{
    public function forTarget(Model $target, int $limit = 20): Collection;

    public function recent(int $limit = 6): Collection;

    public function receivedBy(User $user, int $limit = 10): Collection;

    public function upsertFor(Model $target, User $user, array $attributes): Review;

    public function delete(Review $review): void;
}
