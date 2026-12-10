<?php

namespace Fishinglog\Policies;

use Fishinglog\Models\Angler;
use Fishinglog\Models\User;

class AnglerPolicy
{
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Angler $angler): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $angler->user_id !== null && (string) $angler->user_id === (string) $user->id;
    }

    public function delete(User $user, Angler $angler): bool
    {
        return $user->isAdmin();
    }
}
