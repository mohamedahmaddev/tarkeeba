<?php

namespace App\Policies;

use App\Models\Formula;
use App\Models\User;

class FormulaPolicy
{
    public function view(?User $user, Formula $formula): bool
    {
        if ($formula->isPublished()) {
            return true;
        }

        return $user !== null && ($user->isAdmin() || $user->id === $formula->author_id);
    }

    public function update(User $user, Formula $formula): bool
    {
        return $user->isAdmin() || $user->id === $formula->author_id;
    }

    public function delete(User $user, Formula $formula): bool
    {
        return $user->isAdmin() || $user->id === $formula->author_id;
    }
}
