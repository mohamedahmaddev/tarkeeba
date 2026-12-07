<?php

namespace App\Policies;

use App\Models\Oil;
use App\Models\User;

class OilPolicy
{
    public function update(User $user, Oil $oil): bool
    {
        return $user->isAdmin() || $user->id === $oil->created_by;
    }
}
