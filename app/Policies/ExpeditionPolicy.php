<?php

namespace Fishinglog\Policies;

use Fishinglog\Models\Expedition;
use Fishinglog\Models\User;

class ExpeditionPolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Expedition $expedition): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Expedition $expedition): bool
    {
        return $user->isAdmin();
    }
}
