<?php

namespace Fishinglog\Policies;

use Fishinglog\Models\Angler;
use Fishinglog\Models\Photo;
use Fishinglog\Models\Record;
use Fishinglog\Models\User;

class PhotoPolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Photo $photo): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($photo->user_id !== null && (string) $photo->user_id === (string) $user->id) {
            return true;
        }

        if ($user->angler !== null) {
            $photoable = $photo->photoable;
            if ($photoable instanceof Record && (string) $photoable->anglers_id === (string) $user->angler->id) {
                return true;
            }
            if ($photoable instanceof Angler && (string) $photoable->id === (string) $user->angler->id) {
                return true;
            }
        }

        return false;
    }

    public function delete(User $user, Photo $photo): bool
    {
        return $this->update($user, $photo);
    }
}
