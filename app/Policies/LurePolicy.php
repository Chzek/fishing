<?php

namespace Fishinglog\Policies;

use Fishinglog\Models\Lure;
use Fishinglog\Models\User;

class LurePolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Lure $lure): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Lure $lure): bool
    {
        return $user->isAdmin();
    }

    public function importCatalog(User $user): bool
    {
        return $user->isAdmin();
    }
}
