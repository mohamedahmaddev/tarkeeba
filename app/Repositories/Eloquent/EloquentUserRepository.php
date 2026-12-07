<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentUserRepository implements UserRepositoryInterface
{
    public function topContributors(int $limit = 8): Collection
    {
        return User::query()
            ->whereNull('banned_at')
            ->where('reputation', '>', 0)
            ->orderByDesc('reputation')
            ->limit($limit)
            ->get();
    }

    public function findByUsername(string $username): ?User
    {
        return User::query()->where('username', $username)->first();
    }

    public function search(string $term, int $limit = 10): Collection
    {
        $like = '%'.mb_strtolower(trim($term)).'%';

        return User::query()
            ->whereNull('banned_at')
            ->where(function ($query) use ($like) {
                $query->whereRaw('lower(name) like ?', [$like])
                    ->orWhereRaw('lower(username) like ?', [$like]);
            })
            ->orderByDesc('reputation')
            ->limit($limit)
            ->get();
    }
}
