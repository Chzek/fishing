<?php

namespace Fishinglog\Policies;

use Fishinglog\Models\FishBreed;
use Fishinglog\Models\User;

class FishBreedPolicy
{
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, FishBreed $fishBreed): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, FishBreed $fishBreed): bool
    {
        return $user->isAdmin();
    }
}
