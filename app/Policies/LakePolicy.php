<?php

namespace Fishinglog\Policies;

use Fishinglog\Models\Lake;
use Fishinglog\Models\User;

class LakePolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Lake $lake): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Lake $lake): bool
    {
        return $user->isAdmin();
    }
}
